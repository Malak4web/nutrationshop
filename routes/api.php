<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AdminCustomerController;
use App\Http\Controllers\Api\AdminRbacController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\StoreController;
use Illuminate\Support\Facades\Route;

Route::prefix('store')->group(function () {
    Route::get('/bootstrap', [StoreController::class, 'bootstrap']);
    Route::get('/products', [StoreController::class, 'products']);
    Route::get('/products/{slug}', [StoreController::class, 'show']);
    Route::post('/products/{slug}/reviews', [StoreController::class, 'storeReview']);
    Route::get('/categories/{slug}/seo', [StoreController::class, 'categorySeo']);
    Route::get('/brands', [StoreController::class, 'brands']);
    Route::get('/brands/{slug}', [StoreController::class, 'brandShow']);
    Route::get('/guides', [StoreController::class, 'guides']);
    Route::get('/guides/{slug}', [StoreController::class, 'guideShow']);
    Route::get('/stack-builder', [StoreController::class, 'stackBuilder']);
    Route::post('/coupons/validate', [StoreController::class, 'validateCoupon']);
    Route::post('/subscribe', [StoreController::class, 'subscribe']);
});

Route::post('/orders/payment-proof', [OrderController::class, 'uploadPaymentProof']);
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{orderNumber}', [OrderController::class, 'show']);

Route::prefix('admin')->group(function () {
    Route::post('/login', [AdminController::class, 'login']);

    Route::middleware('admin.auth')->group(function () {
        Route::get('/me', [AdminController::class, 'me']);
        Route::post('/logout', [AdminController::class, 'logout']);
        Route::patch('/profile/password', [AdminController::class, 'updatePassword']);
        Route::get('/overview', [AdminController::class, 'overview']);

        // Media Uploads (Multipart + Clipboard Paste)
        Route::post('/uploads/image', [AdminController::class, 'uploadImage'])
            ->middleware('admin.permission:products.create|products.edit|categories.manage');

        // Orders
        Route::get('/orders/{order}', [AdminController::class, 'showOrder'])
            ->middleware('admin.permission:orders.view');
        Route::patch('/orders/{order}/status', [AdminController::class, 'updateOrderStatus'])
            ->middleware('admin.permission:orders.update_status|orders.manage');
        Route::patch('/orders/{order}', [AdminController::class, 'updateOrder'])
            ->middleware('admin.permission:orders.manage');
        Route::delete('/orders/{order}', [AdminController::class, 'destroyOrder'])
            ->middleware('admin.permission:orders.manage');

        // Products
        Route::post('/products', [AdminController::class, 'storeProduct'])
            ->middleware('admin.permission:products.create');
        Route::patch('/products/{product}', [AdminController::class, 'updateProduct'])
            ->middleware('admin.permission:products.edit');
        Route::delete('/products/{product}', [AdminController::class, 'destroyProduct'])
            ->middleware('admin.permission:products.delete');

        // Categories
        Route::post('/categories', [AdminController::class, 'storeCategory'])
            ->middleware('admin.permission:categories.manage');
        Route::patch('/categories/{category}', [AdminController::class, 'updateCategory'])
            ->middleware('admin.permission:categories.manage');
        Route::delete('/categories/{category}', [AdminController::class, 'destroyCategory'])
            ->middleware('admin.permission:categories.manage');

        // Dynamic Product Attributes
        Route::post('/attributes', [AdminController::class, 'storeAttribute'])
            ->middleware('admin.permission:products.create|products.edit|categories.manage');
        Route::patch('/attributes/{attribute}', [AdminController::class, 'updateAttribute'])
            ->middleware('admin.permission:products.create|products.edit|categories.manage');
        Route::delete('/attributes/{attribute}', [AdminController::class, 'destroyAttribute'])
            ->middleware('admin.permission:products.delete|categories.manage');

        // Customers CRM & Import/Sync
        Route::post('/customers', [AdminCustomerController::class, 'store'])
            ->middleware('admin.permission:customers.manage');
        Route::post('/customers/sync-orders', [AdminCustomerController::class, 'syncFromOrders'])
            ->middleware('admin.permission:customers.import_export|customers.manage');
        Route::post('/customers/import', [AdminCustomerController::class, 'import'])
            ->middleware('admin.permission:customers.import_export');
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])
            ->middleware('admin.permission:customers.view');
        Route::patch('/customers/{customer}', [AdminCustomerController::class, 'update'])
            ->middleware('admin.permission:customers.manage');
        Route::delete('/customers/{customer}', [AdminCustomerController::class, 'destroy'])
            ->middleware('admin.permission:customers.manage');

        // Coupons
        Route::post('/coupons', [AdminController::class, 'storeCoupon'])
            ->middleware('admin.permission:coupons.manage');
        Route::patch('/coupons/{coupon}', [AdminController::class, 'updateCoupon'])
            ->middleware('admin.permission:coupons.manage');
        Route::patch('/coupons/{coupon}/toggle', [AdminController::class, 'toggleCoupon'])
            ->middleware('admin.permission:coupons.manage');
        Route::delete('/coupons/{coupon}', [AdminController::class, 'destroyCoupon'])
            ->middleware('admin.permission:coupons.manage');

        // Product Reviews
        Route::patch('/reviews/{review}', [AdminController::class, 'updateReview'])
            ->middleware('admin.permission:reviews.manage');
        Route::delete('/reviews/{review}', [AdminController::class, 'destroyReview'])
            ->middleware('admin.permission:reviews.manage');

        // Subscribers
        Route::delete('/subscribers/{subscriber}', [AdminController::class, 'destroySubscriber'])
            ->middleware('admin.permission:subscribers.manage');

        // Store Settings & Shipping Zones
        Route::get('/settings', [AdminController::class, 'getSettings'])
            ->middleware('admin.permission:settings.view');
        Route::patch('/settings', [AdminController::class, 'updateSettings'])
            ->middleware('admin.permission:settings.manage');
        Route::post('/settings/test-whatsapp', [AdminController::class, 'testWhatsAppNotification'])
            ->middleware('admin.permission:settings.manage');
        Route::post('/settings/test-email', [AdminController::class, 'testEmailNotification'])
            ->middleware('admin.permission:settings.manage');
        Route::get('/shipping', [AdminController::class, 'getShipping'])
            ->middleware('admin.permission:settings.view');
        Route::patch('/shipping', [AdminController::class, 'updateShipping'])
            ->middleware('admin.permission:settings.manage');

        // Roles, Permissions & Team Management
        Route::get('/roles', [AdminRbacController::class, 'roles'])
            ->middleware('admin.permission:roles.view|admins.manage');
        Route::post('/roles', [AdminRbacController::class, 'storeRole'])
            ->middleware('admin.permission:roles.manage');
        Route::patch('/roles/{role}', [AdminRbacController::class, 'updateRole'])
            ->middleware('admin.permission:roles.manage');
        Route::delete('/roles/{role}', [AdminRbacController::class, 'destroyRole'])
            ->middleware('admin.permission:roles.manage');

        Route::get('/team', [AdminRbacController::class, 'team'])
            ->middleware('admin.permission:admins.view');
        Route::post('/team', [AdminRbacController::class, 'storeTeamMember'])
            ->middleware('admin.permission:admins.manage');
        Route::patch('/team/{adminUser}', [AdminRbacController::class, 'updateTeamMember'])
            ->middleware('admin.permission:admins.manage');
        Route::delete('/team/{adminUser}', [AdminRbacController::class, 'destroyTeamMember'])
            ->middleware('admin.permission:admins.manage');

        Route::get('/activity-logs', [AdminRbacController::class, 'activityLogs'])
            ->middleware('admin.permission:activity.view');
    });
});
