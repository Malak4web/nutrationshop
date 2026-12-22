<?php

use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

// GEO / AI Discovery Files (llms.txt standard)
Route::get('/llms.txt', [SeoController::class, 'llmsTxt']);
Route::get('/llms-full.txt', [SeoController::class, 'llmsFullTxt']);

// Google Merchant Center Free Shopping Feed (RSS 2.0 + Google Base namespace)
Route::get('/feeds/google-merchant.xml', [SeoController::class, 'googleMerchantFeed']);

// Dynamic XML Sitemap + Legacy Yoast/RankMath/RSS 301 Redirects
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::permanentRedirect('/sitemap_index.xml', '/sitemap.xml');
Route::permanentRedirect('/sitemapindex.xml', '/sitemap.xml');
Route::permanentRedirect('/product-sitemap.xml', '/sitemap.xml');
Route::permanentRedirect('/category-sitemap.xml', '/sitemap.xml');
Route::permanentRedirect('/sitemap.rss', '/sitemap.xml');

// Guard against accidental /public/* URLs leaked by shared hosting rewrites
Route::get('/public/{any?}', function (?string $any = '') {
    $target = '/'.ltrim((string) $any, '/');

    return redirect($target === '/' ? '/' : rtrim($target, '/'), 301);
})->where('any', '.*');

// Legacy WordPress / WooCommerce 301 Permanent Redirects (Zero SEO Equity Loss)
Route::get('/product-category/{slug}', [SeoController::class, 'redirectLegacyCategory'])->where('slug', '.*');
Route::get('/product-tag/{slug}', [SeoController::class, 'redirectLegacyTag'])->where('slug', '.*');
Route::get('/shop/page/{page}', fn () => redirect('/shop', 301))->where('page', '[0-9]+');
Route::permanentRedirect('/cart', '/shop');
Route::permanentRedirect('/checkout', '/shop');
Route::permanentRedirect('/compare', '/shop');
Route::permanentRedirect('/my-account', '/track-order');
Route::permanentRedirect('/contact-us', '/contact');
Route::permanentRedirect('/about-us', '/contact');

// Explicitly return 410 Gone for dead WordPress system/spam endpoints so Google de-indexes them cleanly
Route::match(['get', 'head'], '/{wpPath}', [SeoController::class, 'gone'])
    ->where('wpPath', '(wp-admin|wp-content|wp-includes|wp-json|feed|comments|author)(/.*)?|wp-login\.php|xmlrpc\.php|trust\.php');

// All Storefront & Admin SPA Routes (EN & /ar bilingual) with Full Server-Side SEO/AEO/GEO Injection
Route::get('/{any?}', [SeoController::class, 'render'])->where('any', '.*');
