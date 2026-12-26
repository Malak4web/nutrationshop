<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Cache;

final class StoreBootstrapData
{
    public const CACHE_KEY = 'store_bootstrap_payload_v1';

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Build and cache the storefront bootstrap payload.
     *
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(5), function () {
            $categories = Category::query()
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('sort_order')
                ->get();

            $products = Product::query()
                ->with('category:id,name,name_ar,slug')
                ->where('is_active', true)
                ->orderByDesc('is_featured')
                ->orderByDesc('is_bestseller')
                ->orderByDesc('discount_percent')
                ->orderBy('id')
                ->get();

            $featured = $products->where('is_featured', true)->values()->take(6);
            $flashDeals = $products->where('discount_percent', '>', 0)->sortByDesc('discount_percent')->values()->take(8);
            $brands = $products->pluck('brand')->filter()->unique()->sort()->values();

            $logoLocal = '/images/brand/logo.png';
            $logoUrl = file_exists(public_path(ltrim($logoLocal, '/')))
                ? $logoLocal
                : 'https://nutritionshop4me.com/wp-content/uploads/2026/05/Untitled-1.png';

            $settings = StoreSetting::allResolved();

            return [
                'store' => [
                    'name' => $settings['store_name'],
                    'tagline' => $settings['tagline'],
                    'tagline_ar' => $settings['tagline_ar'],
                    'phone' => $settings['phone'],
                    'whatsapp' => $settings['whatsapp'],
                    'currency' => $settings['currency'],
                    'logo' => $logoUrl,
                    'free_shipping_by_amount_enabled' => ($settings['free_shipping_by_amount_enabled'] ?? '1') === '1',
                    'free_shipping_threshold' => (float) $settings['free_shipping_threshold'],
                    'free_shipping_by_qty_enabled' => ($settings['free_shipping_by_qty_enabled'] ?? '0') === '1',
                    'free_shipping_min_qty' => max(1, (int) ($settings['free_shipping_min_qty'] ?? 3)),
                    'free_shaker_threshold' => (float) $settings['free_shaker_threshold'],
                    'flat_shipping_fee' => (float) $settings['flat_shipping_fee'],
                    'shipping_badge' => $settings['shipping_badge'],
                    'announcement_bar' => $settings['announcement_bar'],
                    'instapay_enabled' => ($settings['instapay_enabled'] ?? '1') === '1',
                    'instapay_handle' => $settings['instapay_handle'] ?? '',
                    'instapay_name' => $settings['instapay_name'] ?? '',
                    'vodafone_cash_enabled' => ($settings['vodafone_cash_enabled'] ?? '1') === '1',
                    'vodafone_cash_number' => $settings['vodafone_cash_number'] ?? '',
                    'vodafone_cash_name' => $settings['vodafone_cash_name'] ?? '',
                    'payment_instructions_ar' => $settings['payment_instructions_ar'] ?? '',
                    'payment_instructions_en' => $settings['payment_instructions_en'] ?? '',
                    'admin_whatsapp_notify_number' => $settings['admin_whatsapp_notify_number'] ?? $settings['whatsapp'],
                ],
                'shipping' => ShippingConfig::storefrontPayload($settings),
                'attributes' => ProductAttribute::query()->where('is_active', true)->orderBy('sort_order')->get()->toArray(),
                'categories' => $categories->toArray(),
                'products' => $products->toArray(),
                'featured' => $featured->toArray(),
                'flash_deals' => $flashDeals->toArray(),
                'brands' => $brands->toArray(),
                'coupons' => Coupon::query()->where('is_active', true)->get(['code', 'title', 'type', 'value', 'min_order_amount'])->toArray(),
                'stats' => [
                    'total_products' => $products->count(),
                    'total_categories' => $categories->where('products_count', '>', 0)->count(),
                    'on_sale_count' => $products->where('discount_percent', '>', 0)->count(),
                    'max_discount' => (int) $products->max('discount_percent'),
                ],
            ];
        });
    }
}
