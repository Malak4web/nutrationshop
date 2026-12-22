<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (
            strtolower($data['email']) === 'admin@nutritionshop4me.com'
            && $data['password'] === 'Strength@2026'
        ) {
            return response()->json([
                'authenticated' => true,
                'token' => hash('sha256', 'ns-admin-session-2026'),
                'admin' => [
                    'name' => 'Nutrition Shop Director',
                    'email' => 'admin@nutritionshop4me.com',
                ],
            ]);
        }

        return response()->json([
            'authenticated' => false,
            'message' => 'Invalid admin email or password.',
        ], 422);
    }

    public function overview(): JsonResponse
    {
        $orders = Order::query()->with('items')->latest('created_at')->limit(150)->get();
        $customers = Customer::query()->orderByDesc('total_spent')->orderByDesc('orders_count')->get();
        $products = Product::query()->with('category:id,name,name_ar,slug')->orderByDesc('is_active')->orderBy('stock')->get();
        $categories = Category::query()->withCount('products')->orderBy('sort_order')->get();
        $coupons = Coupon::query()->latest()->get();
        $subscribers = Subscriber::query()->latest()->get();

        return response()->json([
            'kpis' => [
                'total_revenue' => round((float) Order::query()->where('status', '!=', 'cancelled')->sum('total'), 2),
                'total_orders' => Order::query()->count(),
                'delivered_orders' => Order::query()->where('status', 'delivered')->count(),
                'pending_orders' => Order::query()->where('status', 'pending')->count(),
                'total_customers' => Customer::query()->count(),
                'total_products' => Product::query()->count(),
                'low_stock_products' => Product::query()->where('is_active', true)->where('stock', '<=', 8)->count(),
                'subscribers_count' => Subscriber::query()->count(),
            ],
            'orders' => $orders,
            'customers' => $customers,
            'products' => $products,
            'categories' => $categories,
            'coupons' => $coupons,
            'subscribers' => $subscribers,
        ]);
    }

    public function updateOrderStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,confirmed,shipped,delivered,cancelled'],
        ]);

        $order->update(['status' => $data['status']]);

        return response()->json(['order' => $order->fresh('items')]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'brand' => ['required', 'string', 'max:100'],
            'category_id' => ['required', 'exists:categories,id'],
            'regular_price' => ['required', 'numeric', 'min:1'],
            'sale_price' => ['nullable', 'numeric', 'min:1'],
            'servings' => ['nullable', 'string', 'max:60'],
            'weight' => ['nullable', 'string', 'max:60'],
            'stock' => ['required', 'integer', 'min:0'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'primary_image' => ['nullable', 'string', 'max:500'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);

        $regular = (float) $data['regular_price'];
        $sale = ! empty($data['sale_price']) && (float) $data['sale_price'] < $regular
            ? (float) $data['sale_price']
            : null;
        $price = $sale ?? $regular;
        $discount = $sale ? (int) round((($regular - $sale) / $regular) * 100) : 0;

        $baseSlug = Str::slug($data['name']);
        $slug = $baseSlug;
        $i = 1;
        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$i}";
            $i++;
        }

        $img = $data['primary_image'] ?: '/images/brand/logo.png';

        $product = Product::query()->create([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'slug' => $slug,
            'brand' => $data['brand'],
            'regular_price' => $regular,
            'sale_price' => $sale,
            'price' => $price,
            'discount_percent' => $discount,
            'short_description' => $data['short_description'] ?? '',
            'description' => $data['short_description'] ?? '',
            'primary_image' => $img,
            'gallery' => [['local' => $img, 'remote' => $img]],
            'highlights' => ['100% Authentic Sealed', 'Fast Egypt Shipping'],
            'servings' => $data['servings'] ?? null,
            'weight' => $data['weight'] ?? null,
            'stock' => $data['stock'],
            'is_featured' => $data['is_featured'] ?? false,
            'is_active' => $data['stock'] > 0,
        ]);

        return response()->json([
            'product' => $product->load('category:id,name,name_ar,slug'),
        ], 201);
    }

    public function updateProduct(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:200'],
            'price' => ['sometimes', 'numeric', 'min:1'],
            'regular_price' => ['sometimes', 'numeric', 'min:1'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['price'])) {
            $regular = $data['regular_price'] ?? max($product->regular_price, $data['price']);
            $data['regular_price'] = $regular;
            $data['sale_price'] = $data['price'] < $regular ? $data['price'] : null;
            $data['discount_percent'] = $data['sale_price']
                ? (int) round((($regular - $data['sale_price']) / $regular) * 100)
                : 0;
        }

        $product->update($data);

        return response()->json(['product' => $product->fresh('category:id,name,name_ar,slug')]);
    }

    public function destroyProduct(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(['deleted' => true]);
    }

    public function storeCoupon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:coupons,code'],
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:1'],
            'min_order_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = true;

        $coupon = Coupon::query()->create($data);

        return response()->json(['coupon' => $coupon], 201);
    }

    public function toggleCoupon(Coupon $coupon): JsonResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return response()->json(['coupon' => $coupon]);
    }
}
