<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'wp_id',
        'category_id',
        'name',
        'slug',
        'wp_slug',
        'brand',
        'regular_price',
        'sale_price',
        'price',
        'discount_percent',
        'short_description',
        'description',
        'primary_image',
        'gallery',
        'highlights',
        'options',
        'servings',
        'weight',
        'goal_tag',
        'stock',
        'rating',
        'reviews_count',
        'is_featured',
        'is_bestseller',
        'is_active',
    ];

    protected $casts = [
        'regular_price' => 'float',
        'sale_price' => 'float',
        'price' => 'float',
        'rating' => 'float',
        'gallery' => 'array',
        'highlights' => 'array',
        'options' => 'array',
        'is_featured' => 'boolean',
        'is_bestseller' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected $appends = ['savings_amount', 'display_image', 'display_gallery'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->where('is_approved', true)->latest();
    }

    public function getSavingsAmountAttribute(): float
    {
        if ($this->sale_price && $this->regular_price > $this->sale_price) {
            return round($this->regular_price - $this->sale_price, 2);
        }

        return 0.0;
    }

    public function getDisplayImageAttribute(): ?string
    {
        if ($this->primary_image) {
            if (str_starts_with($this->primary_image, '/images/') || str_starts_with($this->primary_image, '/storage/')) {
                if (file_exists(public_path(ltrim($this->primary_image, '/')))) {
                    return $this->primary_image;
                }
            } elseif (str_starts_with($this->primary_image, 'http://') || str_starts_with($this->primary_image, 'https://')) {
                return $this->primary_image;
            }
        }

        $gallery = $this->gallery ?? [];
        $first = $gallery[0] ?? null;

        if (is_array($first)) {
            $local = $first['local'] ?? null;
            if ($local && file_exists(public_path(ltrim($local, '/')))) {
                return $local;
            }

            return $first['remote'] ?? $this->primary_image;
        }

        return is_string($first) ? $first : $this->primary_image;
    }

    public function getDisplayGalleryAttribute(): array
    {
        $gallery = $this->gallery ?? [];
        $resolved = [];

        foreach ($gallery as $item) {
            if (is_array($item)) {
                $local = $item['local'] ?? null;
                $remote = $item['remote'] ?? null;
                if ($local && file_exists(public_path(ltrim($local, '/')))) {
                    $resolved[] = $local;
                } elseif ($remote) {
                    $resolved[] = $remote;
                }
            } elseif (is_string($item)) {
                $resolved[] = $item;
            }
        }

        if (empty($resolved) && $this->display_image) {
            $resolved[] = $this->display_image;
        }

        return array_values(array_unique($resolved));
    }
}
