<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'wp_customer_id',
        'name',
        'email',
        'phone',
        'governorate',
        'city',
        'address',
        'notes',
        'tags',
        'is_registered',
        'source',
        'orders_count',
        'total_spent',
        'last_order_at',
    ];

    protected $casts = [
        'is_registered' => 'boolean',
        'tags' => 'array',
        'total_spent' => 'float',
        'last_order_at' => 'datetime',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
