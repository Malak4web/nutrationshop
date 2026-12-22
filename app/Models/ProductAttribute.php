<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAttribute extends Model
{
    protected $fillable = [
        'name',
        'name_ar',
        'slug',
        'type',
        'preset_values',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'preset_values' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
