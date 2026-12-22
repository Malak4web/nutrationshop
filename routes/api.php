<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\StoreController;
use Illuminate\Support\Facades\Route;

Route::prefix('store')->group(function () {
    Route::get('/bootstrap', [StoreController::class, 'bootstrap']);
    Route::get('/products', [StoreController::class, 'products']);
    Route::get('/products/{slug}', [StoreController::class, 'show']);
    Route::get('/stack-builder', [StoreController::class, 'stackBuilder']);
    Route::post('/coupons/validate', [StoreController::class, 'validateCoupon']);
    Route::post('/subscribe', [StoreController::class, 'subscribe']);
});

Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{orderNumber}', [OrderController::class, 'show']);

Route::prefix('admin')->group(function () {
    Route::post('/login', [AdminController::class, 'login']);
    Route::get('/overview', [AdminController::class, 'overview']);
    Route::patch('/orders/{order}/status', [AdminController::class, 'updateOrderStatus']);
    Route::post('/products', [AdminController::class, 'storeProduct']);
    Route::patch('/products/{product}', [AdminController::class, 'updateProduct']);
    Route::delete('/products/{product}', [AdminController::class, 'destroyProduct']);
    Route::post('/coupons', [AdminController::class, 'storeCoupon']);
    Route::patch('/coupons/{coupon}/toggle', [AdminController::class, 'toggleCoupon']);
});
