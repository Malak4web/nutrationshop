<?php

namespace App\Models;

use App\Support\ArabicProductCatalog;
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
        'short_description_ar',
        'description',
        'description_ar',
        'primary_image',
        'gallery',
        'highlights',
        'highlights_ar',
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
        'highlights_ar' => 'array',
        'options' => 'array',
        'is_featured' => 'boolean',
        'is_bestseller' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'savings_amount',
        'display_image',
        'display_gallery',
        'display_short_description_ar',
        'display_description_ar',
        'display_highlights_ar',
    ];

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

    public function getDisplayShortDescriptionArAttribute(): string
    {
        if (filled($this->short_description_ar)) {
            return (string) $this->short_description_ar;
        }

        return ArabicProductCatalog::entries()[$this->slug]['short_ar']
            ?? ArabicProductCatalog::fallbackShortAr($this);
    }

    public function getDisplayDescriptionArAttribute(): string
    {
        if (filled($this->description_ar)) {
            return (string) $this->description_ar;
        }

        return ArabicProductCatalog::entries()[$this->slug]['desc_ar']
            ?? ArabicProductCatalog::fallbackDescriptionAr($this);
    }

    /**
     * @return list<string>
     */
    public function getDisplayHighlightsArAttribute(): array
    {
        if (is_array($this->highlights_ar) && count($this->highlights_ar) > 0) {
            return $this->highlights_ar;
        }

        return ArabicProductCatalog::entries()[$this->slug]['highlights_ar']
            ?? (is_array($this->highlights) ? $this->highlights : []);
    }
}
