<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'user_id',
        'product_id',
        'product_name',
        'quantity',
        'unit_price',
        'total_amount',
        'currency',
        'address_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'payment_status',
        'order_status',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'shipping_id',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address' => 'array',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
