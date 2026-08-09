<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">

    <title>Order Confirmed</title>
</head>

<body style="margin: 0; padding: 0; background-color: #f4f6f8; font-family: Arial, Helvetica, sans-serif;">

<div style="max-width: 650px; margin: 30px auto; background: #ffffff; border-radius: 10px; overflow: hidden;">

    <div style="padding: 25px; background-color: #111827; color: #ffffff;">
        <h1 style="margin: 0;">
            Order Confirmed
        </h1>

        <p style="margin: 8px 0 0;">
            Thank you for your purchase.
        </p>
    </div>

    <div style="padding: 30px;">

        <p>
            Hello {{ $order->customer_name }},
        </p>

        <p>
            Your payment has been successfully verified and your order has been confirmed.
        </p>

        <h2 style="font-size: 18px; margin-top: 30px;">
            Order Details
        </h2>

        <table width="100%" cellpadding="10" cellspacing="0" style="border-collapse: collapse;">

            <tr>
                <td style="border-bottom: 1px solid #eeeeee;">
                    <strong>Order Number</strong>
                </td>

                <td style="border-bottom: 1px solid #eeeeee; text-align: right;">
                    {{ $order->order_number }}
                </td>
            </tr>

            <tr>
                <td style="border-bottom: 1px solid #eeeeee;">
                    <strong>Product</strong>
                </td>

                <td style="border-bottom: 1px solid #eeeeee; text-align: right;">
                    {{ $order->product_name }}
                </td>
            </tr>

            <tr>
                <td style="border-bottom: 1px solid #eeeeee;">
                    <strong>Quantity</strong>
                </td>

                <td style="border-bottom: 1px solid #eeeeee; text-align: right;">
                    {{ $order->quantity }}
                </td>
            </tr>

            <tr>
                <td style="border-bottom: 1px solid #eeeeee;">
                    <strong>Unit Price</strong>
                </td>

                <td style="border-bottom: 1px solid #eeeeee; text-align: right;">
                    {{ $order->currency }} {{ number_format($order->unit_price, 2) }}
                </td>
            </tr>

            <tr>
                <td style="border-bottom: 1px solid #eeeeee;">
                    <strong>Total Amount</strong>
                </td>

                <td style="border-bottom: 1px solid #eeeeee; text-align: right;">
                    <strong>
                        {{ $order->currency }} {{ number_format($order->total_amount, 2) }}
                    </strong>
                </td>
            </tr>

            <tr>
                <td>
                    <strong>Payment Status</strong>
                </td>

                <td style="text-align: right;">
                    {{ ucfirst($order->payment_status) }}
                </td>
            </tr>

        </table>

        <h2 style="font-size: 18px; margin-top: 30px;">
            Shipping Address
        </h2>

        <div style="padding: 15px; background-color: #f9fafb; border-radius: 6px;">

            <strong>
                {{ $order->shipping_address['name'] ?? '' }}
            </strong>

            <br>

            {{ $order->shipping_address['address_line_1'] ?? '' }}

            @if(!empty($order->shipping_address['address_line_2']))
                <br>
                {{ $order->shipping_address['address_line_2'] }}
            @endif

            <br>

            {{ $order->shipping_address['city'] ?? '' }},
            {{ $order->shipping_address['state'] ?? '' }}

            <br>

            {{ $order->shipping_address['postal_code'] ?? '' }}

            <br>

            {{ $order->shipping_address['country'] ?? '' }}

            <br>

            Phone:
            {{ $order->shipping_address['phone'] ?? '' }}

        </div>

        <p style="margin-top: 30px;">
            We will process your order shortly.
        </p>

        <p>
            Thank you for shopping with us.
        </p>

    </div>

    <div style="padding: 20px; text-align: center; background-color: #f9fafb; color: #6b7280; font-size: 13px;">

        This is an automated email. Please do not reply to this email.

    </div>

</div>

</body>
</html>

