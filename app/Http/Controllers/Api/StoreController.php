<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function bootstrap(): JsonResponse
    {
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

        return response()->json([
            'store' => [
                'name' => 'NUTRITION SHOP',
                'tagline' => 'Strength Starts Here',
                'tagline_ar' => 'القوة تبدأ من هنا',
                'phone' => '+20 122 828 8658',
                'whatsapp' => '201228288658',
                'currency' => 'EGP',
                'logo' => $logoUrl,
                'free_shipping_threshold' => 2500,
                'free_shaker_threshold' => 3500,
                'flat_shipping_fee' => 75,
                'shipping_badge' => 'All Egypt Fast Shipping',
            ],
            'categories' => $categories,
            'products' => $products,
            'featured' => $featured,
            'flash_deals' => $flashDeals,
            'brands' => $brands,
            'coupons' => Coupon::query()->where('is_active', true)->get(['code', 'title', 'type', 'value', 'min_order_amount']),
            'stats' => [
                'total_products' => $products->count(),
                'total_categories' => $categories->where('products_count', '>', 0)->count(),
                'on_sale_count' => $products->where('discount_percent', '>', 0)->count(),
                'max_discount' => (int) $products->max('discount_percent'),
            ],
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with('category:id,name,name_ar,slug')
            ->where('is_active', true);

        if ($category = $request->string('category')->trim()->toString()) {
            if ($category !== 'all') {
                $query->whereHas('category', fn ($q) => $q->where('slug', $category));
            }
        }

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        if ($brand = $request->string('brand')->trim()->toString()) {
            if ($brand !== 'all') {
                $query->where('brand', $brand);
            }
        }

        if ($request->boolean('on_sale')) {
            $query->where('discount_percent', '>', 0);
        }

        if ($minPrice = $request->input('min_price')) {
            $query->where('price', '>=', (float) $minPrice);
        }

        if ($maxPrice = $request->input('max_price')) {
            $query->where('price', '<=', (float) $maxPrice);
        }

        match ($request->string('sort')->toString()) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'discount' => $query->orderByDesc('discount_percent')->orderByDesc('is_featured'),
            'newest' => $query->orderByDesc('id'),
            default => $query->orderByDesc('is_featured')->orderByDesc('is_bestseller')->orderBy('id'),
        };

        return response()->json([
            'products' => $query->get(),
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $product = Product::query()
            ->with('category:id,name,name_ar,slug')
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Product::query()
            ->with('category:id,name,name_ar,slug')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->limit(4)
            ->get();

        return response()->json([
            'product' => $product,
            'related' => $related,
        ]);
    }

    public function stackBuilder(Request $request): JsonResponse
    {
        $goal = $request->string('goal')->toString() ?: 'lean-muscle';
        $level = $request->string('level')->toString() ?: 'intermediate';

        $categoryMap = [
            'lean-muscle' => ['whey-protein', 'creatine', 'amino'],
            'bulk-mass' => ['mass-gainer', 'creatine', 'vitamins'],
            'fat-loss' => ['fat-burner', 'whey-protein', 'vitamins'],
            'strength-power' => ['pre-work-out', 'creatine', 'amino'],
            'health-recovery' => ['vitamins', 'amino', 'whey-protein'],
        ];

        $slugs = $categoryMap[$goal] ?? $categoryMap['lean-muscle'];
        $picked = collect();

        foreach ($slugs as $slug) {
            $query = Product::query()
                ->with('category:id,name,name_ar,slug')
                ->where('is_active', true)
                ->whereHas('category', fn ($q) => $q->where('slug', $slug));

            if ($level === 'starter') {
                $query->orderBy('price');
            } elseif ($level === 'pro') {
                $query->orderByDesc('price');
            } else {
                $query->orderByDesc('is_bestseller')->orderByDesc('discount_percent');
            }

            if ($item = $query->first()) {
                $picked->push($item);
            }
        }

        $regularTotal = round($picked->sum('price'), 2);
        $bundleDiscount = round($regularTotal * 0.10, 2);
        $bundleTotal = round($regularTotal - $bundleDiscount, 2);

        return response()->json([
            'goal' => $goal,
            'level' => $level,
            'items' => $picked->values(),
            'regular_total' => $regularTotal,
            'bundle_discount_percent' => 10,
            'bundle_discount' => $bundleDiscount,
            'bundle_total' => $bundleTotal,
        ]);
    }

    public function validateCoupon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $coupon = Coupon::query()
            ->whereRaw('UPPER(code) = ?', [strtoupper(trim($data['code']))])
            ->where('is_active', true)
            ->first();

        if (! $coupon) {
            return response()->json([
                'valid' => false,
                'message' => 'Invalid or expired promo code.',
            ], 422);
        }

        if ($data['subtotal'] < $coupon->min_order_amount) {
            return response()->json([
                'valid' => false,
                'message' => 'Minimum order of '.number_format($coupon->min_order_amount, 0).' EGP required for this code.',
            ], 422);
        }

        $discount = $coupon->type === 'percent'
            ? round($data['subtotal'] * ($coupon->value / 100), 2)
            : min($coupon->value, (float) $data['subtotal']);

        return response()->json([
            'valid' => true,
            'coupon' => $coupon,
            'discount_amount' => $discount,
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'contact' => ['required', 'string', 'max:120'],
            'goal' => ['nullable', 'string', 'max:60'],
        ]);

        Subscriber::query()->updateOrCreate(
            ['contact' => trim($data['contact'])],
            ['goal' => $data['goal'] ?? null],
        );

        return response()->json([
            'ok' => true,
            'promo_code' => 'NS10',
            'message' => 'Welcome to the Nutrition Shop VIP Club! Use code NS10 for 10% OFF.',
        ]);
    }
}
