<?php

use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

// Dynamic XML Sitemap + Legacy Yoast/RankMath 301 Redirects
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::permanentRedirect('/sitemap_index.xml', '/sitemap.xml');
Route::permanentRedirect('/product-sitemap.xml', '/sitemap.xml');
Route::permanentRedirect('/category-sitemap.xml', '/sitemap.xml');

// Legacy WordPress / WooCommerce 301 Permanent Redirects (Zero SEO Equity Loss)
Route::get('/product-category/{slug}', [SeoController::class, 'redirectLegacyCategory'])->where('slug', '.*');
Route::permanentRedirect('/cart', '/shop');
Route::permanentRedirect('/checkout', '/shop');
Route::permanentRedirect('/my-account', '/track-order');
Route::permanentRedirect('/contact-us', '/contact');
Route::permanentRedirect('/about-us', '/contact');

// All Storefront & Admin SPA Routes with Server-Side SEO Injection
Route::get('/{any?}', [SeoController::class, 'render'])->where('any', '.*');
