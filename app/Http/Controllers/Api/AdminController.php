<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\LogsAdminActivity;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\AdminRole;
use App\Models\AdminSession;
use App\Models\AdminUser;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductReview;
use App\Models\StoreSetting;
use App\Models\Subscriber;
use App\Support\AdminBootstrapper;
use App\Support\AdminPermissions;
use App\Support\OrderEmailNotifier;
use App\Support\ShippingConfig;
use App\Support\StoreBootstrapData;
use App\Support\WhatsAppNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    use LogsAdminActivity;

    public function login(Request $request): JsonResponse
    {
        AdminBootstrapper::ensureInitialized();

        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $admin = AdminUser::query()
            ->with('role')
            ->whereRaw('LOWER(email) = ?', [strtolower(trim($data['email']))])
            ->first();

        if (! $admin || ! Hash::check($data['password'], $admin->password)) {
            return response()->json([
                'authenticated' => false,
                'message' => 'Invalid admin email or password.',
            ], 422);
        }

        if (! $admin->is_active) {
            return response()->json([
                'authenticated' => false,
                'message' => 'This staff account is currently suspended. Contact a Super Admin.',
            ], 403);
        }

        $plainToken = Str::random(64);
        AdminSession::query()->create([
            'admin_user_id' => $admin->id,
            'token_hash' => hash('sha256', $plainToken),
            'device_name' => Str::limit((string) $request->userAgent(), 150, ''),
            'ip_address' => $request->ip(),
            'last_used_at' => now(),
            'expires_at' => now()->addDays(14),
        ]);

        $admin->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $this->recordActivity(
            $request,
            'admin.login',
            "Signed in to Admin Portal ({$admin->role?->name})",
            'admin_user',
            $admin->id,
            null,
            $admin,
        );

        return response()->json([
            'authenticated' => true,
            'token' => $plainToken,
            'admin' => $admin->toAuthPayload(),
            'permission_catalog' => AdminPermissions::catalog(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $admin = $this->currentAdmin($request);

        return response()->json([
            'admin' => $admin?->toAuthPayload(),
            'permission_catalog' => AdminPermissions::catalog(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var AdminSession|null $session */
        $session = $request->attributes->get('admin_session');
        if ($session) {
            $session->delete();
        }

        $this->recordActivity($request, 'admin.logout', 'Signed out of Admin Portal');

        return response()->json(['logged_out' => true]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $admin = $this->currentAdmin($request);
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'max:100'],
        ]);

        if (! $admin || ! Hash::check($data['current_password'], $admin->password)) {
            return response()->json(['message' => 'Current password is incorrect.'], 422);
        }

        $admin->update(['password' => Hash::make($data['new_password'])]);
        $this->recordActivity($request, 'admin.password_changed', 'Changed own account password', 'admin_user', $admin->id);

        return response()->json(['updated' => true]);
    }

    public function overview(Request $request): JsonResponse
    {
        $admin = $this->currentAdmin($request);

        // Keep customer directory automatically synchronized with any unlinked orders
        if (Order::query()->whereNull('customer_id')->exists()) {
            AdminBootstrapper::syncCustomersFromOrders();
        }

        $canOrders = $admin->hasAnyPermission(['orders.view', 'dashboard.view']);
        $canCustomers = $admin->hasAnyPermission(['customers.view', 'dashboard.view']);
        $canProducts = $admin->hasAnyPermission(['products.view', 'dashboard.view']);
        $canCategories = $admin->hasAnyPermission(['categories.view', 'products.view', 'dashboard.view']);
        $canCoupons = $admin->hasPermission('coupons.view');
        $canSubscribers = $admin->hasPermission('subscribers.view');
        $canReviews = $admin->hasPermission('reviews.view');
        $canTeam = $admin->hasPermission('admins.view');
        $canRoles = $admin->hasPermission('roles.view');
        $canActivity = $admin->hasAnyPermission(['activity.view', 'dashboard.view']);
        $canSettings = $admin->hasPermission('settings.view');

        $totalOrders = Order::query()->count();
        $nonCancelledOrders = Order::query()->where('status', '!=', 'cancelled');
        $nonCancelledCount = (clone $nonCancelledOrders)->count();
        $totalRevenue = round((float) (clone $nonCancelledOrders)->sum('total'), 2);
        $deliveredCount = Order::query()->where('status', 'delivered')->count();
        $pendingCount = Order::query()->where('status', 'pending')->count();
        $confirmedCount = Order::query()->where('status', 'confirmed')->count();
        $shippedCount = Order::query()->where('status', 'shipped')->count();
        $cancelledCount = Order::query()->where('status', 'cancelled')->count();

        $todayRevenue = round((float) Order::query()
            ->where('status', '!=', 'cancelled')
            ->whereDate('created_at', today())
            ->sum('total'), 2);

        $avgOrderValue = $nonCancelledCount > 0 ? round($totalRevenue / $nonCancelledCount, 2) : 0;
        $fulfillmentRate = $nonCancelledCount > 0 ? (int) round(($deliveredCount / $nonCancelledCount) * 100) : 0;

        // 14-day sales & orders trend
        $trend = [];
        $startDate = now()->subDays(13)->startOfDay();
        $recentOrders = Order::query()
            ->where('created_at', '>=', $startDate)
            ->get(['total', 'status', 'created_at']);

        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $key = $day->format('Y-m-d');
            $dayOrders = $recentOrders->filter(fn ($o) => optional($o->created_at)->format('Y-m-d') === $key);
            $dayRevenue = round((float) $dayOrders->where('status', '!=', 'cancelled')->sum('total'), 2);
            $trend[] = [
                'date' => $key,
                'label' => $day->format('d M'),
                'orders' => $dayOrders->count(),
                'revenue' => $dayRevenue,
            ];
        }

        // Top selling products
        $topProducts = OrderItem::query()
            ->selectRaw('product_name, SUM(quantity) as units_sold, SUM(line_total) as revenue')
            ->groupBy('product_name')
            ->orderByDesc('units_sold')
            ->limit(6)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->product_name,
                'units_sold' => (int) $row->units_sold,
                'revenue' => round((float) $row->revenue, 2),
            ]);

        // Top governorates
        $topGovernorates = Order::query()
            ->selectRaw('governorate, COUNT(*) as orders_count, SUM(CASE WHEN status != \'cancelled\' THEN total ELSE 0 END) as revenue')
            ->whereNotNull('governorate')
            ->groupBy('governorate')
            ->orderByDesc('orders_count')
            ->limit(6)
            ->get()
            ->map(fn ($row) => [
                'governorate' => $row->governorate ?: 'Egypt',
                'orders_count' => (int) $row->orders_count,
                'revenue' => round((float) $row->revenue, 2),
            ]);

        return response()->json([
            'admin' => $admin->toAuthPayload(),
            'permission_catalog' => AdminPermissions::catalog(),
            'kpis' => [
                'total_revenue' => $totalRevenue,
                'today_revenue' => $todayRevenue,
                'avg_order_value' => $avgOrderValue,
                'fulfillment_rate' => $fulfillmentRate,
                'total_orders' => $totalOrders,
                'delivered_orders' => $deliveredCount,
                'pending_orders' => $pendingCount,
                'confirmed_orders' => $confirmedCount,
                'shipped_orders' => $shippedCount,
                'cancelled_orders' => $cancelledCount,
                'total_customers' => Customer::query()->count(),
                'repeat_customers' => Customer::query()->where('orders_count', '>=', 2)->count(),
                'total_products' => Product::query()->count(),
                'active_products' => Product::query()->where('is_active', true)->count(),
                'low_stock_products' => Product::query()->where('is_active', true)->where('stock', '<=', 8)->count(),
                'out_of_stock_products' => Product::query()->where('stock', '<=', 0)->count(),
                'subscribers_count' => Subscriber::query()->count(),
                'reviews_count' => ProductReview::query()->count(),
                'pending_reviews' => ProductReview::query()->where('is_approved', false)->count(),
                'team_count' => AdminUser::query()->count(),
                'roles_count' => AdminRole::query()->count(),
            ],
            'analytics' => [
                'trend' => $trend,
                'status_breakdown' => [
                    'pending' => $pendingCount,
                    'confirmed' => $confirmedCount,
                    'shipped' => $shippedCount,
                    'delivered' => $deliveredCount,
                    'cancelled' => $cancelledCount,
                ],
                'top_products' => $topProducts,
                'top_governorates' => $topGovernorates,
            ],
            'orders' => $canOrders ? Order::query()->with('items')->latest('created_at')->limit(250)->get() : [],
            'customers' => $canCustomers ? Customer::query()->orderByDesc('total_spent')->orderByDesc('orders_count')->get() : [],
            'products' => $canProducts ? Product::query()->with('category:id,name,name_ar,slug')->orderByDesc('is_active')->orderBy('stock')->get() : [],
            'attributes' => ($canProducts || $canCategories) ? ProductAttribute::query()->orderBy('sort_order')->orderBy('id')->get() : [],
            'categories' => $canCategories ? Category::query()->withCount('products')->orderBy('sort_order')->get() : [],
            'coupons' => $canCoupons ? Coupon::query()->latest()->get() : [],
            'subscribers' => $canSubscribers ? Subscriber::query()->latest()->get() : [],
            'reviews' => $canReviews ? ProductReview::query()->with('product:id,name,slug')->latest()->limit(150)->get() : [],
            'team' => $canTeam ? AdminUser::query()->with('role:id,name,slug,is_system,permissions')->orderBy('id')->get() : [],
            'roles' => $canRoles ? AdminRole::query()->withCount('users')->orderByDesc('is_system')->orderBy('id')->get() : [],
            'activity_logs' => $canActivity ? AdminActivityLog::query()->latest('created_at')->limit(60)->get() : [],
            'settings' => $canSettings ? StoreSetting::allResolved() : null,
            'shipping_config' => $canSettings ? ShippingConfig::resolve() : null,
        ]);
    }

    /**
     * Upload a product or category image via multipart file OR clipboard base64 data URL.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $folder = 'images/uploads/'.now()->format('Y-m');
        $targetDir = public_path($folder);
        File::ensureDirectoryExists($targetDir);

        if ($request->hasFile('file')) {
            $request->validate([
                'file' => ['required', 'image', 'mimes:jpeg,jpg,png,webp,gif,avif', 'max:8192'],
            ]);

            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png');
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }

            $filename = 'img-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$ext;
            $file->move($targetDir, $filename);

            $url = '/'.$folder.'/'.$filename;
            $this->recordActivity($request, 'media.uploaded', "Uploaded image {$filename}", 'media', null, ['url' => $url]);

            return response()->json([
                'url' => $url,
                'filename' => $filename,
            ], 201);
        }

        if ($request->filled('data_url')) {
            $request->validate([
                'data_url' => ['required', 'string', 'max:12000000'],
            ]);

            $dataUrl = (string) $request->input('data_url');
            if (! preg_match('/^data:image\/(png|jpe?g|webp|gif);base64,(.+)$/i', $dataUrl, $matches)) {
                return response()->json([
                    'message' => 'Invalid pasted image format. Supported: PNG, JPG, WEBP, GIF.',
                ], 422);
            }

            $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
            $binary = base64_decode($matches[2], true);

            if ($binary === false || strlen($binary) > 8 * 1024 * 1024 || @getimagesizefromstring($binary) === false) {
                return response()->json([
                    'message' => 'Clipboard data is not a valid image or exceeds 8MB.',
                ], 422);
            }

            $filename = 'paste-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$ext;
            file_put_contents($targetDir.DIRECTORY_SEPARATOR.$filename, $binary);

            $url = '/'.$folder.'/'.$filename;
            $this->recordActivity($request, 'media.pasted', "Pasted image from clipboard {$filename}", 'media', null, ['url' => $url]);

            return response()->json([
                'url' => $url,
                'filename' => $filename,
            ], 201);
        }

        return response()->json([
            'message' => 'Provide an image file or pasted clipboard image.',
        ], 422);
    }

    public function showOrder(Order $order): JsonResponse
    {
        return response()->json([
            'order' => $order->load(['items', 'customer']),
        ]);
    }

    public function updateOrderStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,confirmed,shipped,delivered,cancelled'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
        ]);

        $oldStatus = $order->status;
        $order->update([
            'status' => $data['status'],
            'tracking_number' => array_key_exists('tracking_number', $data) ? $data['tracking_number'] : $order->tracking_number,
        ]);

        if ($order->customer_id) {
            AdminBootstrapper::syncCustomersFromOrders();
        }

        $this->recordActivity(
            $request,
            'order.status_updated',
            "Changed order {$order->order_number} status from {$oldStatus} to {$data['status']}",
            'order',
            $order->id,
        );

        return response()->json(['order' => $order->fresh('items')]);
    }

    public function updateOrder(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'in:pending,confirmed,shipped,delivered,cancelled'],
            'payment_status' => ['sometimes', 'in:pending,under_review,verified,rejected'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
            'governorate' => ['sometimes', 'string', 'max:80'],
            'city' => ['sometimes', 'string', 'max:80'],
            'address' => ['sometimes', 'string', 'max:400'],
            'payment_method' => ['sometimes', 'in:cod,instapay,vodafone_cash,whatsapp'],
        ]);

        $order->update($data);

        $this->recordActivity(
            $request,
            'order.updated',
            "Updated details/payment status for order {$order->order_number}",
            'order',
            $order->id,
        );

        return response()->json(['order' => $order->fresh('items')]);
    }

    public function destroyOrder(Request $request, Order $order): JsonResponse
    {
        $number = $order->order_number;
        $id = $order->id;
        $order->items()->delete();
        $order->delete();
        AdminBootstrapper::syncCustomersFromOrders();

        $this->recordActivity($request, 'order.deleted', "Deleted order {$number}", 'order', $id);

        return response()->json(['deleted' => true]);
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
            'goal_tag' => ['nullable', 'string', 'max:60'],
            'stock' => ['required', 'integer', 'min:0'],
            'short_description' => ['nullable', 'string', 'max:1500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'primary_image' => ['nullable', 'string', 'max:500'],
            'gallery' => ['nullable', 'array', 'max:12'],
            'gallery.*' => ['string', 'max:500'],
            'highlights' => ['nullable', 'array', 'max:10'],
            'highlights.*' => ['string', 'max:160'],
            'options' => ['nullable', 'array', 'max:12'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_bestseller' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $regular = (float) $data['regular_price'];
        $sale = ! empty($data['sale_price']) && (float) $data['sale_price'] < $regular
            ? (float) $data['sale_price']
            : null;
        $price = $sale ?? $regular;
        $discount = $sale ? (int) round((($regular - $sale) / $regular) * 100) : 0;

        $baseSlug = Str::slug($data['name']) ?: 'product';
        $slug = $baseSlug;
        $i = 1;
        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$i}";
            $i++;
        }

        $galleryUrls = array_values(array_filter(array_unique($data['gallery'] ?? [])));
        $primary = ! empty($data['primary_image']) ? trim($data['primary_image']) : ($galleryUrls[0] ?? '/images/brand/logo.png');
        if (! in_array($primary, $galleryUrls, true)) {
            array_unshift($galleryUrls, $primary);
        }

        $galleryFormatted = array_map(fn (string $url) => ['local' => $url, 'remote' => $url], $galleryUrls);
        $highlights = ! empty($data['highlights'])
            ? array_values(array_filter(array_map('trim', $data['highlights'])))
            : ['100% Authentic Sealed', 'Fast Egypt Shipping'];

        $product = Product::query()->create([
            'category_id' => $data['category_id'],
            'name' => trim($data['name']),
            'slug' => $slug,
            'brand' => trim($data['brand']),
            'regular_price' => $regular,
            'sale_price' => $sale,
            'price' => $price,
            'discount_percent' => $discount,
            'short_description' => $data['short_description'] ?? '',
            'description' => ! empty($data['description']) ? $data['description'] : ($data['short_description'] ?? ''),
            'primary_image' => $primary,
            'gallery' => $galleryFormatted,
            'highlights' => $highlights,
            'options' => $this->sanitizeProductOptions($data['options'] ?? []),
            'servings' => $data['servings'] ?? null,
            'weight' => $data['weight'] ?? null,
            'goal_tag' => $data['goal_tag'] ?? null,
            'stock' => $data['stock'],
            'is_featured' => $data['is_featured'] ?? false,
            'is_bestseller' => $data['is_bestseller'] ?? false,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : ($data['stock'] > 0),
        ]);

        $this->recordActivity($request, 'product.created', "Added product \"{$product->name}\" ({$product->price} EGP)", 'product', $product->id);
        StoreBootstrapData::forget();

        return response()->json([
            'product' => $product->load('category:id,name,name_ar,slug'),
        ], 201);
    }

    public function updateProduct(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:200'],
            'brand' => ['sometimes', 'string', 'max:100'],
            'category_id' => ['sometimes', 'exists:categories,id'],
            'price' => ['sometimes', 'numeric', 'min:1'],
            'regular_price' => ['sometimes', 'numeric', 'min:1'],
            'sale_price' => ['nullable', 'numeric', 'min:1'],
            'servings' => ['nullable', 'string', 'max:60'],
            'weight' => ['nullable', 'string', 'max:60'],
            'goal_tag' => ['nullable', 'string', 'max:60'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'short_description' => ['nullable', 'string', 'max:1500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'primary_image' => ['nullable', 'string', 'max:500'],
            'gallery' => ['nullable', 'array', 'max:12'],
            'gallery.*' => ['string', 'max:500'],
            'highlights' => ['nullable', 'array', 'max:10'],
            'highlights.*' => ['string', 'max:160'],
            'options' => ['nullable', 'array', 'max:12'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_bestseller' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('regular_price', $data) || array_key_exists('sale_price', $data)) {
            $regular = (float) ($data['regular_price'] ?? $product->regular_price);
            $saleRaw = array_key_exists('sale_price', $data) ? $data['sale_price'] : $product->sale_price;
            $sale = ! empty($saleRaw) && (float) $saleRaw < $regular ? (float) $saleRaw : null;
            $data['regular_price'] = $regular;
            $data['sale_price'] = $sale;
            $data['price'] = $sale ?? $regular;
            $data['discount_percent'] = $sale ? (int) round((($regular - $sale) / $regular) * 100) : 0;
        } elseif (isset($data['price'])) {
            $regular = max((float) $product->regular_price, (float) $data['price']);
            $data['regular_price'] = $regular;
            $data['sale_price'] = (float) $data['price'] < $regular ? (float) $data['price'] : null;
            $data['discount_percent'] = $data['sale_price']
                ? (int) round((($regular - $data['sale_price']) / $regular) * 100)
                : 0;
        }

        if (array_key_exists('gallery', $data) || array_key_exists('primary_image', $data)) {
            $galleryUrls = array_values(array_filter(array_unique($data['gallery'] ?? $product->display_gallery)));
            $primary = ! empty($data['primary_image']) ? trim($data['primary_image']) : ($galleryUrls[0] ?? $product->primary_image);
            if ($primary && ! in_array($primary, $galleryUrls, true)) {
                array_unshift($galleryUrls, $primary);
            }
            $data['primary_image'] = $primary;
            $data['gallery'] = array_map(fn (string $url) => ['local' => $url, 'remote' => $url], $galleryUrls);
        }

        if (array_key_exists('highlights', $data)) {
            $data['highlights'] = array_values(array_filter(array_map('trim', $data['highlights'] ?? [])));
        }

        if (array_key_exists('options', $data)) {
            $data['options'] = $this->sanitizeProductOptions($data['options'] ?? []);
        }

        $product->update($data);

        $this->recordActivity($request, 'product.updated', "Updated product \"{$product->name}\"", 'product', $product->id);
        StoreBootstrapData::forget();

        return response()->json(['product' => $product->fresh('category:id,name,name_ar,slug')]);
    }

    public function destroyProduct(Request $request, Product $product): JsonResponse
    {
        $name = $product->name;
        $id = $product->id;
        $product->delete();

        $this->recordActivity($request, 'product.deleted', "Deleted product \"{$name}\"", 'product', $id);
        StoreBootstrapData::forget();

        return response()->json(['deleted' => true]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_ar' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'local_image' => ['nullable', 'string', 'max:500'],
            'goal_tag' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);

        $baseSlug = Str::slug($data['name']) ?: 'category';
        $slug = $baseSlug;
        $i = 1;
        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$i}";
            $i++;
        }

        $img = ! empty($data['local_image']) ? trim($data['local_image']) : null;

        $category = Category::query()->create([
            'name' => trim($data['name']),
            'name_ar' => $data['name_ar'] ?? null,
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'local_image' => $img,
            'image_url' => $img,
            'goal_tag' => $data['goal_tag'] ?? null,
            'sort_order' => $data['sort_order'] ?? ((int) Category::query()->max('sort_order') + 1),
            'is_featured' => $data['is_featured'] ?? true,
        ]);

        $this->recordActivity($request, 'category.created', "Created category \"{$category->name}\"", 'category', $category->id);
        StoreBootstrapData::forget();

        return response()->json(['category' => $category->loadCount('products')], 201);
    }

    public function updateCategory(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'name_ar' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'local_image' => ['nullable', 'string', 'max:500'],
            'goal_tag' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('local_image', $data) && $data['local_image']) {
            $data['image_url'] = $data['local_image'];
        }

        $category->update($data);
        $this->recordActivity($request, 'category.updated', "Updated category \"{$category->name}\"", 'category', $category->id);
        StoreBootstrapData::forget();

        return response()->json(['category' => $category->fresh()->loadCount('products')]);
    }

    public function destroyCategory(Request $request, Category $category): JsonResponse
    {
        if ($category->products()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a category that still has products. Move or delete its products first.',
            ], 422);
        }

        $name = $category->name;
        $id = $category->id;
        $category->delete();

        $this->recordActivity($request, 'category.deleted', "Deleted category \"{$name}\"", 'category', $id);
        StoreBootstrapData::forget();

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
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = true;

        $coupon = Coupon::query()->create($data);
        $this->recordActivity($request, 'coupon.created', "Created promo code {$coupon->code}", 'coupon', $coupon->id);

        return response()->json(['coupon' => $coupon], 201);
    }

    public function updateCoupon(Request $request, Coupon $coupon): JsonResponse
    {
        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:40', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'title' => ['sometimes', 'string', 'max:120'],
            'type' => ['sometimes', 'in:percent,fixed'],
            'value' => ['sometimes', 'numeric', 'min:1'],
            'min_order_amount' => ['sometimes', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim($data['code']));
        }

        $coupon->update($data);
        $this->recordActivity($request, 'coupon.updated', "Updated promo code {$coupon->code}", 'coupon', $coupon->id);

        return response()->json(['coupon' => $coupon->fresh()]);
    }

    public function toggleCoupon(Request $request, Coupon $coupon): JsonResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);
        $state = $coupon->is_active ? 'activated' : 'paused';
        $this->recordActivity($request, 'coupon.toggled', "Promo code {$coupon->code} {$state}", 'coupon', $coupon->id);

        return response()->json(['coupon' => $coupon]);
    }

    public function destroyCoupon(Request $request, Coupon $coupon): JsonResponse
    {
        $code = $coupon->code;
        $id = $coupon->id;
        $coupon->delete();

        $this->recordActivity($request, 'coupon.deleted', "Deleted promo code {$code}", 'coupon', $id);

        return response()->json(['deleted' => true]);
    }

    public function updateReview(Request $request, ProductReview $review): JsonResponse
    {
        $data = $request->validate([
            'is_approved' => ['sometimes', 'boolean'],
            'is_verified' => ['sometimes', 'boolean'],
        ]);

        $review->update($data);
        $this->recordActivity($request, 'review.moderated', "Moderated review #{$review->id} by {$review->author_name}", 'review', $review->id);

        return response()->json(['review' => $review->fresh('product:id,name,slug')]);
    }

    public function destroyReview(Request $request, ProductReview $review): JsonResponse
    {
        $id = $review->id;
        $author = $review->author_name;
        $review->delete();

        $this->recordActivity($request, 'review.deleted', "Deleted review #{$id} by {$author}", 'review', $id);

        return response()->json(['deleted' => true]);
    }

    public function destroySubscriber(Request $request, Subscriber $subscriber): JsonResponse
    {
        $contact = $subscriber->contact;
        $id = $subscriber->id;
        $subscriber->delete();

        $this->recordActivity($request, 'subscriber.deleted', "Removed subscriber {$contact}", 'subscriber', $id);

        return response()->json(['deleted' => true]);
    }

    public function getSettings(): JsonResponse
    {
        return response()->json([
            'settings' => StoreSetting::allResolved(),
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $allowedKeys = array_keys(StoreSetting::defaults());
        $data = $request->validate([
            'store_name' => ['sometimes', 'string', 'max:100'],
            'tagline' => ['sometimes', 'string', 'max:160'],
            'tagline_ar' => ['sometimes', 'string', 'max:160'],
            'phone' => ['sometimes', 'string', 'max:40'],
            'whatsapp' => ['sometimes', 'string', 'max:30'],
            'currency' => ['sometimes', 'string', 'max:10'],
            'free_shipping_by_amount_enabled' => ['sometimes', 'in:0,1'],
            'free_shipping_threshold' => ['sometimes', 'numeric', 'min:0'],
            'free_shipping_by_qty_enabled' => ['sometimes', 'in:0,1'],
            'free_shipping_min_qty' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'free_shaker_threshold' => ['sometimes', 'numeric', 'min:0'],
            'flat_shipping_fee' => ['sometimes', 'numeric', 'min:0'],
            'shipping_badge' => ['sometimes', 'string', 'max:120'],
            'announcement_bar' => ['nullable', 'string', 'max:250'],
            'instapay_enabled' => ['sometimes', 'in:0,1'],
            'instapay_handle' => ['nullable', 'string', 'max:150'],
            'instapay_name' => ['nullable', 'string', 'max:150'],
            'vodafone_cash_enabled' => ['sometimes', 'in:0,1'],
            'vodafone_cash_number' => ['nullable', 'string', 'max:40'],
            'vodafone_cash_name' => ['nullable', 'string', 'max:150'],
            'payment_instructions_ar' => ['nullable', 'string', 'max:500'],
            'payment_instructions_en' => ['nullable', 'string', 'max:500'],
            'admin_whatsapp_notify_enabled' => ['sometimes', 'in:0,1'],
            'admin_whatsapp_notify_number' => ['nullable', 'string', 'max:40'],
            'admin_whatsapp_provider' => ['sometimes', 'in:none,callmebot,ultramsg,meta_cloud,webhook'],
            'admin_whatsapp_api_key' => ['nullable', 'string', 'max:300'],
            'admin_whatsapp_instance_id' => ['nullable', 'string', 'max:150'],
            'admin_whatsapp_webhook_url' => ['nullable', 'string', 'max:500'],
            'admin_email_notify_enabled' => ['sometimes', 'in:0,1'],
            'admin_email_notify_recipients' => ['nullable', 'string', 'max:2000'],
            'mail_driver' => ['sometimes', 'in:env,brevo,resend,sendmail,smtp'],
            'mail_api_key' => ['nullable', 'string', 'max:300'],
            'mail_host' => ['nullable', 'string', 'max:200'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_encryption' => ['sometimes', 'in:ssl,tls,none'],
            'mail_username' => ['nullable', 'string', 'max:200'],
            'mail_password' => ['nullable', 'string', 'max:300'],
            'mail_from_address' => ['nullable', 'email', 'max:200'],
            'mail_from_name' => ['nullable', 'string', 'max:120'],
            'ga4_measurement_id' => ['nullable', 'string', 'max:40'],
            'gtm_container_id' => ['nullable', 'string', 'max:40'],
        ]);

        foreach ($data as $key => $val) {
            if (! in_array($key, $allowedKeys, true)) {
                continue;
            }
            StoreSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => (string) ($val ?? ''), 'group' => 'general']
            );
        }

        StoreBootstrapData::forget();
        $this->recordActivity($request, 'settings.updated', 'Updated store, payment & WhatsApp settings', 'settings');

        return response()->json([
            'settings' => StoreSetting::allResolved(),
        ]);
    }

    public function storeAttribute(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'type' => ['required', 'in:pills,swatch,select'],
            'preset_values' => ['nullable', 'array', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $baseSlug = Str::slug($data['name']) ?: 'attr';
        $slug = $baseSlug;
        $i = 1;
        while (ProductAttribute::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$i}";
            $i++;
        }

        $attr = ProductAttribute::query()->create([
            'name' => trim($data['name']),
            'name_ar' => ! empty($data['name_ar']) ? trim($data['name_ar']) : null,
            'slug' => $slug,
            'type' => $data['type'],
            'preset_values' => $this->sanitizeAttributePresets($data['preset_values'] ?? []),
            'sort_order' => $data['sort_order'] ?? ((int) ProductAttribute::query()->max('sort_order') + 1),
            'is_active' => $data['is_active'] ?? true,
        ]);

        $this->recordActivity($request, 'attribute.created', "Created dynamic attribute \"{$attr->name}\"", 'attribute', $attr->id);
        StoreBootstrapData::forget();

        return response()->json(['attribute' => $attr], 201);
    }

    public function updateAttribute(Request $request, ProductAttribute $attribute): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'type' => ['sometimes', 'in:pills,swatch,select'],
            'preset_values' => ['nullable', 'array', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('preset_values', $data)) {
            $data['preset_values'] = $this->sanitizeAttributePresets($data['preset_values'] ?? []);
        }

        $attribute->update($data);
        $this->recordActivity($request, 'attribute.updated', "Updated dynamic attribute \"{$attribute->name}\"", 'attribute', $attribute->id);
        StoreBootstrapData::forget();

        return response()->json(['attribute' => $attribute->fresh()]);
    }

    public function destroyAttribute(Request $request, ProductAttribute $attribute): JsonResponse
    {
        $name = $attribute->name;
        $id = $attribute->id;
        $attribute->delete();

        $this->recordActivity($request, 'attribute.deleted', "Deleted dynamic attribute \"{$name}\"", 'attribute', $id);
        StoreBootstrapData::forget();

        return response()->json(['deleted' => true]);
    }

    public function testWhatsAppNotification(Request $request): JsonResponse
    {
        $settings = StoreSetting::allResolved();
        $target = $request->string('phone')->trim()->toString() ?: ($settings['admin_whatsapp_notify_number'] ?? '');
        $msg = "✅ اختبار إشعارات الطلبات - Nutrition Shop\nتم ربط رقم الواتساب بنجاح: {$target}\nالوقت: ".now()->format('Y-m-d H:i');

        $result = WhatsAppNotifier::sendRawMessage($target, $msg, $settings);
        $waUrl = WhatsAppNotifier::normalizePhone($target) !== ''
            ? 'https://wa.me/'.WhatsAppNotifier::normalizePhone($target).'?text='.rawurlencode($msg)
            : null;

        return response()->json([
            'sent' => $result['sent'],
            'log' => $result['log'],
            'wa_url' => $waUrl,
        ]);
    }

    public function testEmailNotification(Request $request): JsonResponse
    {
        $recipients = $request->has('recipients')
            ? $request->string('recipients')->trim()->toString()
            : null;

        $result = OrderEmailNotifier::sendTestEmail($recipients);

        return response()->json($result);
    }

    public function getShipping(): JsonResponse
    {
        $settings = StoreSetting::allResolved();

        return response()->json([
            'shipping_config' => ShippingConfig::resolve(),
            'free_shipping_by_amount_enabled' => ($settings['free_shipping_by_amount_enabled'] ?? '1') === '1',
            'free_shipping_threshold' => (float) ($settings['free_shipping_threshold'] ?? 2500),
            'free_shipping_by_qty_enabled' => ($settings['free_shipping_by_qty_enabled'] ?? '0') === '1',
            'free_shipping_min_qty' => max(1, (int) ($settings['free_shipping_min_qty'] ?? 3)),
        ]);
    }

    public function updateShipping(Request $request): JsonResponse
    {
        $data = $request->validate([
            'zones' => ['required', 'array', 'min:1'],
            'zones.*.key' => ['required', 'string', 'in:cairo,giza,delta,upper_egypt'],
            'zones.*.shipping_fee' => ['required', 'numeric', 'min:0', 'max:10000'],
            'zones.*.payment_methods' => ['required', 'array', 'min:1'],
            'zones.*.payment_methods.*' => ['required', 'string', 'in:cod,instapay,vodafone_cash,whatsapp'],
            'governorates' => ['required', 'array', 'min:1'],
            'governorates.*.name_en' => ['required', 'string', 'max:80'],
            'governorates.*.zone' => ['required', 'string', 'in:cairo,giza,delta,upper_egypt'],
            'governorates.*.custom_shipping_fee' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'governorates.*.custom_payment_methods' => ['nullable', 'array'],
            'governorates.*.custom_payment_methods.*' => ['string', 'in:cod,instapay,vodafone_cash,whatsapp'],
            'governorates.*.is_active' => ['sometimes', 'boolean'],
            'free_shipping_by_amount_enabled' => ['sometimes', 'boolean'],
            'free_shipping_threshold' => ['sometimes', 'numeric', 'min:0'],
            'free_shipping_by_qty_enabled' => ['sometimes', 'boolean'],
            'free_shipping_min_qty' => ['sometimes', 'integer', 'min:1', 'max:500'],
        ]);

        if (array_key_exists('free_shipping_by_amount_enabled', $data)) {
            StoreSetting::query()->updateOrCreate(
                ['key' => 'free_shipping_by_amount_enabled'],
                ['value' => $data['free_shipping_by_amount_enabled'] ? '1' : '0', 'group' => 'general']
            );
        }

        if (array_key_exists('free_shipping_threshold', $data)) {
            StoreSetting::query()->updateOrCreate(
                ['key' => 'free_shipping_threshold'],
                ['value' => (string) $data['free_shipping_threshold'], 'group' => 'general']
            );
        }

        if (array_key_exists('free_shipping_by_qty_enabled', $data)) {
            StoreSetting::query()->updateOrCreate(
                ['key' => 'free_shipping_by_qty_enabled'],
                ['value' => $data['free_shipping_by_qty_enabled'] ? '1' : '0', 'group' => 'general']
            );
        }

        if (array_key_exists('free_shipping_min_qty', $data)) {
            StoreSetting::query()->updateOrCreate(
                ['key' => 'free_shipping_min_qty'],
                ['value' => (string) $data['free_shipping_min_qty'], 'group' => 'general']
            );
        }

        $saved = ShippingConfig::save($data);

        $this->recordActivity(
            $request,
            'shipping.updated',
            'Updated shipping zones, governorate rates, and regional payment methods',
            'shipping'
        );

        return response()->json([
            'shipping_config' => $saved,
            'settings' => StoreSetting::allResolved(),
        ]);
    }

    /**
     * @param  array<int, mixed>  $presets
     * @return list<array{label: string, label_ar: ?string, color: ?string}>
     */
    private function sanitizeAttributePresets(array $presets): array
    {
        $clean = [];
        foreach ($presets as $p) {
            if (is_string($p) && trim($p) !== '') {
                $clean[] = ['label' => trim($p), 'label_ar' => null, 'color' => null];
            } elseif (is_array($p) && ! empty(trim((string) ($p['label'] ?? '')))) {
                $clean[] = [
                    'label' => trim((string) $p['label']),
                    'label_ar' => ! empty($p['label_ar']) ? trim((string) $p['label_ar']) : null,
                    'color' => ! empty($p['color']) ? trim((string) $p['color']) : null,
                ];
            }
        }

        return $clean;
    }

    /**
     * @param  array<int, mixed>  $options
     * @return list<array<string, mixed>>
     */
    private function sanitizeProductOptions(array $options): array
    {
        $clean = [];
        foreach ($options as $group) {
            if (! is_array($group)) {
                continue;
            }
            $name = trim((string) ($group['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $values = [];
            foreach ($group['values'] ?? [] as $val) {
                if (! is_array($val)) {
                    continue;
                }
                $label = trim((string) ($val['label'] ?? ''));
                if ($label === '') {
                    continue;
                }
                $values[] = [
                    'label' => $label,
                    'label_ar' => ! empty($val['label_ar']) ? trim((string) $val['label_ar']) : null,
                    'color' => ! empty($val['color']) ? trim((string) $val['color']) : null,
                    'price_delta' => (float) ($val['price_delta'] ?? 0),
                    'stock' => isset($val['stock']) && $val['stock'] !== '' ? max(0, (int) $val['stock']) : null,
                    'image' => ! empty($val['image']) ? trim((string) $val['image']) : null,
                ];
            }
            if (empty($values)) {
                continue;
            }
            $clean[] = [
                'attribute_id' => ! empty($group['attribute_id']) ? (int) $group['attribute_id'] : null,
                'name' => $name,
                'name_ar' => ! empty($group['name_ar']) ? trim((string) $group['name_ar']) : null,
                'type' => in_array($group['type'] ?? 'pills', ['pills', 'swatch', 'select'], true) ? $group['type'] : 'pills',
                'required' => (bool) ($group['required'] ?? true),
                'values' => $values,
            ];
        }

        return $clean;
    }
}
