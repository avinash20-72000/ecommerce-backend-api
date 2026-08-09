<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreatePaymentRequest;
use App\Http\Requests\VerifyPaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;
use App\Mail\OrderConfirmedMail;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PaymentController extends Controller
{
    public function create(CreatePaymentRequest $request): JsonResponse
    {
        $user = $request->user();

        $address = $user->addresses()
            ->where('id', $request->address_id)
            ->first();

        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid address.',
                'errors' => [],
            ], 404);
        }

        $product = config("products.{$request->product_id}");

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid product.',
                'errors' => [],
            ], 404);
        }

        $quantity = $request->integer('quantity');

        $unitPrice = $product['price'];

        $totalAmount = $unitPrice * $quantity;

        $amountInPaise = $totalAmount * 100;

        // Create Razorpay Order


        try {
            $api = new Api(
                config('services.razorpay.key_id'),
                config('services.razorpay.key_secret')
            );

            $receipt = 'receipt_' . $user->id . '_' . now()->format('YmdHis');

            $razorpayOrder = $api->order->create([
                'receipt' => $receipt,
                'amount' => $amountInPaise,
                'currency' => $product['currency'],
            ]);

            Log::info('Razorpay order created', [
                'user_id' => $user->id,
                'product_id' => $product['id'],
                'quantity' => $quantity,
                'amount' => $amountInPaise,
                'currency' => $product['currency'],
                'razorpay_order_id' => $razorpayOrder['id'],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment order created successfully.',
                'data' => [
                    'razorpay_key' => config('services.razorpay.key_id'),
                    'razorpay_order_id' => $razorpayOrder['id'],
                    'amount' => $amountInPaise,
                    'currency' => $product['currency'],
                    'product' => [
                        'id' => $product['id'],
                        'name' => $product['name'],
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_amount' => $totalAmount,
                    ],
                ],
            ], 201);
        } catch (Throwable $e) {
            Log::error('Razorpay order creation failed', [
                'user_id' => $user->id,
                'product_id' => $request->product_id,
                'quantity' => $quantity,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to create payment order.',
                'errors' => [],
            ], 500);
        }
    }

    public function verify(VerifyPaymentRequest $request): JsonResponse
    {
        $user = $request->user();
        $address = $user->addresses()
            ->where('id', $request->address_id)
            ->first();

        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid address.',
                'errors' => [],
            ], 404);
        }

        $product = config("products.{$request->product_id}");

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid product.',
                'errors' => [],
            ], 404);
        }

        // Check Duplicate Payment

        $existingPayment = Payment::where(
            'razorpay_payment_id',
            $request->razorpay_payment_id
        )->first();

        if ($existingPayment) {
            return response()->json([
                'success' => true,
                'message' => 'Payment has already been processed.',
                'data' => [
                    'order' => $existingPayment->order,
                ],
            ]);
        }

        //  Verify Razorpay Signature


        try {
            $api = new Api(
                config('services.razorpay.key_id'),
                config('services.razorpay.key_secret')
            );

            $api->utility->verifyPaymentSignature([
                'razorpay_order_id' => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_signature' => $request->razorpay_signature,
            ]);

            Log::info('Razorpay payment signature verified', [
                'user_id' => $user->id,
                'razorpay_order_id' => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
            ]);
        } catch (Throwable $e) {

            Log::warning('Razorpay payment verification failed', [
                'user_id' => $user->id,
                'razorpay_order_id' => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed.',
                'errors' => [],
            ], 400);
        }

        // Calculate Trusted Amount


        $quantity = $request->integer('quantity');

        $unitPrice = $product['price'];

        $totalAmount = $unitPrice * $quantity;

        // Create Order + Payment Atomically

        try {
            $result = DB::transaction(function () use (
                $user,
                $address,
                $product,
                $quantity,
                $unitPrice,
                $totalAmount,
                $request
            ) {

                // Double Check Duplicate Payment Inside Transaction

                $existingPayment = Payment::where(
                    'razorpay_payment_id',
                    $request->razorpay_payment_id
                )->lockForUpdate()->first();

                if ($existingPayment) {
                    return [
                        'order' => $existingPayment->order,
                        'already_processed' => true,
                    ];
                }

                // Create Order

                $order = Order::create([
                    'order_number' => 'TEMP',

                    'user_id' => $user->id,

                    'product_id' => $product['id'],
                    'product_name' => $product['name'],

                    'quantity' => $quantity,

                    'unit_price' => $unitPrice,
                    'total_amount' => $totalAmount,

                    'currency' => $product['currency'],

                    'address_id' => $address->id,

                    'customer_name' => $user->name,
                    'customer_email' => $user->email,
                    'customer_phone' => $user->phone,

                    'shipping_address' => [
                        'name' => $address->name,
                        'phone' => $address->phone,
                        'address_line_1' => $address->address_line_1,
                        'address_line_2' => $address->address_line_2,
                        'city' => $address->city,
                        'state' => $address->state,
                        'postal_code' => $address->postal_code,
                        'country' => $address->country,
                    ],

                    'payment_status' => 'paid',
                    'order_status' => 'confirmed',

                    'razorpay_order_id' => $request->razorpay_order_id,
                    'razorpay_payment_id' => $request->razorpay_payment_id,
                    'razorpay_signature' => $request->razorpay_signature,
                ]);

                //  Generate Customer-Facing Order Number

                $order->update([
                    'order_number' => 'ORD-' .
                        now()->format('Ymd') . '-' .
                        str_pad(
                            $order->id,
                            6,
                            '0',
                            STR_PAD_LEFT
                        ),
                ]);

                //  Create Payment

                $payment = Payment::create([
                    'order_id' => $order->id,
                    'user_id' => $user->id,

                    'razorpay_order_id' => $request->razorpay_order_id,
                    'razorpay_payment_id' => $request->razorpay_payment_id,
                    'razorpay_signature' => $request->razorpay_signature,

                    'amount' => $totalAmount,
                    'currency' => $product['currency'],

                    'status' => 'success',

                    'paid_at' => now(),
                ]);

                return [
                    'order' => $order->fresh(),
                    'payment' => $payment,
                    'already_processed' => false,
                ];
            });

            if ($result['already_processed']) {
                return response()->json([
                    'success' => true,
                    'message' => 'Payment has already been processed.',
                    'data' => [
                        'order' => $result['order'],
                    ],
                ]);
            }

            Log::info('Order created successfully', [
                'order_id' => $result['order']->id,
                'order_number' => $result['order']->order_number,
                'user_id' => $user->id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
            ]);

            try {
                Mail::to($result['order']->customer_email)
                    ->send(new OrderConfirmedMail($result['order']));
            } catch (Throwable $e) {

                Log::error('Order confirmation email failed', [
                    'order_id' => $result['order']->id,
                    'order_number' => $result['order']->order_number,
                    'email' => $result['order']->customer_email,
                    'error' => $e->getMessage(),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment verified and order created successfully.',
                'data' => [
                    'order' => $result['order'],
                    'payment' => $result['payment'],
                ],
            ], 201);
        } catch (Throwable $e) {

            Log::error('Order/payment creation failed', [
                'user_id' => $user->id,
                'razorpay_order_id' => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to complete the order.',
                'errors' => [],
            ], 500);
        }
    }
}
