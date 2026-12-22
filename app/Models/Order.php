<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'wp_order_id',
        'customer_id',
        'order_number',
        'customer_name',
        'customer_phone',
        'customer_email',
        'governorate',
        'city',
        'address',
        'notes',
        'admin_notes',
        'payment_method',
        'payment_proof_image',
        'payment_reference',
        'payment_status',
        'status',
        'tracking_number',
        'subtotal',
        'discount_amount',
        'shipping_fee',
        'total',
        'coupon_code',
        'free_shaker_included',
        'whatsapp_notified',
        'whatsapp_notify_log',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'subtotal' => 'float',
        'discount_amount' => 'float',
        'shipping_fee' => 'float',
        'total' => 'float',
        'free_shaker_included' => 'boolean',
        'whatsapp_notified' => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
