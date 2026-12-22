<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code',
        'title',
        'type',
        'value',
        'min_order_amount',
        'used_count',
        'max_uses',
        'is_active',
        'expires_at',
    ];

    protected $casts = [
        'value' => 'float',
        'min_order_amount' => 'float',
        'used_count' => 'integer',
        'max_uses' => 'integer',
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
    ];
}
