<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VerifyPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'razorpay_order_id' => [
                'required',
                'string',
                'max:255',
            ],

            'razorpay_payment_id' => [
                'required',
                'string',
                'max:255',
            ],

            'razorpay_signature' => [
                'required',
                'string',
                'max:255',
            ],

            'product_id' => [
                'required',
                'string',
                'max:100',
            ],

            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:10',
            ],

            'address_id' => [
                'required',
                'integer',
                'exists:addresses,id',
            ],
        ];
    }
}
