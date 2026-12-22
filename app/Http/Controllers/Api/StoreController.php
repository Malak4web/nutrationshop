<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductReview;
use App\Models\StoreSetting;
use App\Models\Subscriber;
use App\Support\SeoKnowledge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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

        $settings = StoreSetting::allResolved();

        return response()->json([
            'store' => [
                'name' => $settings['store_name'],
                'tagline' => $settings['tagline'],
                'tagline_ar' => $settings['tagline_ar'],
                'phone' => $settings['phone'],
                'whatsapp' => $settings['whatsapp'],
                'currency' => $settings['currency'],
                'logo' => $logoUrl,
                'free_shipping_threshold' => (float) $settings['free_shipping_threshold'],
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
            'attributes' => ProductAttribute::query()->where('is_active', true)->orderBy('sort_order')->get(),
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
            ->with(['category:id,name,name_ar,slug', 'reviews'])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Product::query()
            ->with('category:id,name,name_ar,slug')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->limit(4)
            ->get();

        $dbReviews = $product->reviews->map(fn (ProductReview $r) => [
            'id' => $r->id,
            'author_name' => $r->author_name,
            'city' => $r->city ?: 'Egypt',
            'rating' => $r->rating,
            'title' => $r->title,
            'body' => $r->body,
            'is_verified' => $r->is_verified,
            'date' => optional($r->created_at)->format('Y-m-d'),
        ])->values()->all();

        $reviews = count($dbReviews) > 0
            ? $dbReviews
            : SeoKnowledge::fallbackReviewsForProduct($product);

        return response()->json([
            'product' => $product,
            'brand_slug' => $product->brand ? Str::slug($product->brand) : null,
            'faqs' => SeoKnowledge::productFaqs($product),
            'reviews' => $reviews,
            'related' => $related,
        ]);
    }

    public function storeReview(Request $request, string $slug): JsonResponse
    {
        $product = Product::query()->where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'author_name' => ['required', 'string', 'min:2', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        $review = $product->reviews()->create([
            'author_name' => trim($data['author_name']),
            'city' => ! empty($data['city']) ? trim($data['city']) : 'Cairo, Egypt',
            'rating' => (int) $data['rating'],
            'title' => ! empty($data['title']) ? trim($data['title']) : null,
            'body' => trim($data['body']),
            'is_verified' => true,
            'is_approved' => true,
        ]);

        $approvedCount = $product->reviews()->count();
        $avgRating = round((float) $product->reviews()->avg('rating'), 2);
        $product->update([
            'reviews_count' => max((int) $product->reviews_count, $approvedCount),
            'rating' => $avgRating > 0 ? $avgRating : $product->rating,
        ]);

        return response()->json([
            'review' => [
                'id' => $review->id,
                'author_name' => $review->author_name,
                'city' => $review->city,
                'rating' => $review->rating,
                'title' => $review->title,
                'body' => $review->body,
                'is_verified' => $review->is_verified,
                'date' => optional($review->created_at)->format('Y-m-d'),
            ],
            'message' => 'Thank you! Your review has been published.',
        ], 201);
    }

    public function categorySeo(string $slug): JsonResponse
    {
        $category = Category::query()
            ->with(['products' => fn ($q) => $q->where('is_active', true)])
            ->where('slug', strtolower($slug))
            ->firstOrFail();

        $relatedGuide = collect(SeoKnowledge::guides())
            ->firstWhere('category_slug', $category->slug);

        return response()->json([
            'category' => $category->only(['id', 'name', 'name_ar', 'slug', 'description']),
            'faqs' => SeoKnowledge::categoryFaqs($category, $category->products),
            'related_guide' => $relatedGuide ? [
                'slug' => $relatedGuide['slug'],
                'title_en' => $relatedGuide['title_en'],
                'title_ar' => $relatedGuide['title_ar'],
                'quick_answer_en' => $relatedGuide['quick_answer_en'],
                'quick_answer_ar' => $relatedGuide['quick_answer_ar'],
            ] : null,
        ]);
    }

    public function brands(): JsonResponse
    {
        $brands = SeoKnowledge::allBrands()->map(fn (array $b) => [
            'name' => $b['name'],
            'slug' => $b['slug'],
            'origin' => $b['origin'],
            'summary_en' => $b['summary_en'],
            'summary_ar' => $b['summary_ar'],
            'products_count' => $b['products_count'],
            'min_price' => $b['min_price'],
            'max_price' => $b['max_price'],
            'featured_image' => $b['featured_image'],
            'categories' => $b['categories'],
        ])->values();

        return response()->json(['brands' => $brands]);
    }

    public function brandShow(string $slug): JsonResponse
    {
        $brand = SeoKnowledge::findBrand($slug);
        abort_if(! $brand, 404);

        return response()->json([
            'brand' => [
                'name' => $brand['name'],
                'slug' => $brand['slug'],
                'origin' => $brand['origin'],
                'summary_en' => $brand['summary_en'],
                'summary_ar' => $brand['summary_ar'],
                'products_count' => $brand['products_count'],
                'min_price' => $brand['min_price'],
                'max_price' => $brand['max_price'],
                'featured_image' => $brand['featured_image'],
                'categories' => $brand['categories'],
            ],
            'products' => $brand['products'],
            'faqs' => SeoKnowledge::brandFaqs($brand),
        ]);
    }

    public function guides(): JsonResponse
    {
        $guides = collect(SeoKnowledge::guides())->map(fn (array $g) => [
            'slug' => $g['slug'],
            'category_slug' => $g['category_slug'],
            'updated_at' => $g['updated_at'],
            'reading_minutes' => $g['reading_minutes'],
            'title_en' => $g['title_en'],
            'title_ar' => $g['title_ar'],
            'quick_answer_en' => $g['quick_answer_en'],
            'quick_answer_ar' => $g['quick_answer_ar'],
        ])->values();

        return response()->json(['guides' => $guides]);
    }

    public function guideShow(string $slug): JsonResponse
    {
        $guide = SeoKnowledge::findGuide($slug);
        abort_if(! $guide, 404);

        return response()->json(['guide' => $guide]);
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

        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            return response()->json([
                'valid' => false,
                'message' => 'This promo code has expired.',
            ], 422);
        }

        if ($coupon->max_uses && $coupon->used_count >= $coupon->max_uses) {
            return response()->json([
                'valid' => false,
                'message' => 'This promo code has reached its usage limit.',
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
