<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'name',
        'name_ar',
        'slug',
        'description',
        'image_url',
        'local_image',
        'goal_tag',
        'sort_order',
        'is_featured',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
    ];

    protected $appends = ['display_image'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function getDisplayImageAttribute(): ?string
    {
        if ($this->local_image && file_exists(public_path(ltrim($this->local_image, '/')))) {
            return $this->local_image;
        }

        return $this->image_url;
    }
}
