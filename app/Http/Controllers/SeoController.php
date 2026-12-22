<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SeoController extends Controller
{
    private function baseUrl(Request $request): string
    {
        return rtrim($request->getSchemeAndHttpHost(), '/');
    }

    private function absoluteImage(?string $path, string $baseUrl): string
    {
        if (! $path) {
            return $baseUrl.'/images/brand/logo.png';
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        return $baseUrl.'/'.ltrim($path, '/');
    }

    /**
     * 301 Permanent Redirect for legacy WooCommerce /product-category/{slug}
     */
    public function redirectLegacyCategory(string $slug): RedirectResponse
    {
        $slugMap = [
            'amino-acids' => 'amino',
            'whey-protein' => 'whey-protein',
            'creatine' => 'creatine',
            'fat-burner' => 'fat-burner',
            'mass-gainer' => 'mass-gainer',
            'mass-gainers' => 'mass-gainer',
            'pre-work-out' => 'pre-work-out',
            'pre-workout' => 'pre-work-out',
            'sarms' => 'sarms',
            'peptide' => 'retatrutide',
            'retatrutide' => 'retatrutide',
            'vitamins' => 'vitamins',
            'testosterone-booster' => 'testosterone-booster',
        ];

        $target = $slugMap[strtolower($slug)] ?? $slug;

        if (Category::query()->where('slug', $target)->exists()) {
            return redirect("/categories/{$target}", 301);
        }

        return redirect('/categories', 301);
    }

    /**
     * Render SPA with full Server-Side SEO Meta, Canonical, OG, JSON-LD & SSR fallback
     */
    public function render(Request $request): View|RedirectResponse
    {
        $baseUrl = $this->baseUrl($request);
        $path = '/'.ltrim($request->path(), '/');
        if ($path === '//') {
            $path = '/';
        }

        // Handle legacy /product/{wp_slug} 301 redirect if it differs from canonical slug
        if (preg_match('#^/product/([^/]+)$#', $path, $m)) {
            $requestedSlug = urldecode($m[1]);
            $product = Product::query()
                ->with('category')
                ->where('slug', $requestedSlug)
                ->first();

            if (! $product) {
                $byWpSlug = Product::query()
                    ->with('category')
                    ->where('wp_slug', $requestedSlug)
                    ->first();

                if ($byWpSlug) {
                    return redirect("/product/{$byWpSlug->slug}", 301);
                }
            }

            if ($product) {
                return $this->renderProductView($product, $baseUrl);
            }
        }

        // Category Detail Page
        if (preg_match('#^/categories/([^/]+)$#', $path, $m)) {
            $catSlug = urldecode($m[1]);
            $category = Category::query()
                ->with(['products' => fn ($q) => $q->where('is_active', true)->limit(24)])
                ->where('slug', $catSlug)
                ->first();

            if ($category) {
                return $this->renderCategoryView($category, $baseUrl);
            }
        }

        // Admin & Private pages: noindex
        if (str_starts_with($path, '/admin') || str_starts_with($path, '/wishlist')) {
            return view('app', [
                'seo' => [
                    'title' => str_starts_with($path, '/admin')
                        ? 'Admin Portal — NUTRITION SHOP'
                        : 'Saved Wishlist — NUTRITION SHOP',
                    'description' => 'NUTRITION SHOP Egypt — Strength Starts Here.',
                    'canonical' => $baseUrl.$path,
                    'robots' => 'noindex, nofollow',
                    'og_type' => 'website',
                    'og_image' => $baseUrl.'/images/brand/logo.png',
                    'schemas' => [],
                    'ssr_heading' => 'NUTRITION SHOP',
                    'ssr_body' => 'Strength Starts Here.',
                ],
            ]);
        }

        // Core Public Pages (Home, Shop, Categories, Stack Builder, Track Order, Contact)
        $pageMeta = match ($path) {
            '/shop' => [
                'title' => 'Shop All Supplements in Egypt | Whey, Creatine, Pre-Workout — NUTRITION SHOP',
                'description' => 'Browse 100% authentic factory-sealed Whey Protein, Creatine, Mass Gainers, Pre-Workout, Fat Burners, SARMs, and Vitamins with fast shipping across Egypt.',
            ],
            '/categories' => [
                'title' => 'All Supplement Categories | NUTRITION SHOP Egypt',
                'description' => 'Explore Whey Protein, Creatine, Mass Gainers, Amino Acids, Fat Burners, Pre-Workout, Vitamins, SARMs & Peptides delivered fast across Egypt.',
            ],
            '/stack-builder' => [
                'title' => 'Build Your Custom Supplement Stack & Save 10% | NUTRITION SHOP Egypt',
                'description' => 'Choose your fitness goal and build a 3-product supplement stack with automatic 10% bundle savings and free express shipping across Egypt.',
            ],
            '/track-order' => [
                'title' => 'Track Your Order | NUTRITION SHOP Egypt',
                'description' => 'Track your Nutrition Shop Egypt supplement delivery in real time.',
            ],
            '/contact' => [
                'title' => '24/7 Support & Authenticity Guarantee | NUTRITION SHOP Egypt',
                'description' => 'Contact Nutrition Shop Egypt 24/7 at +20 122 828 8658. 100% authentic sealed supplements, Cash on Delivery, fast shipping to all Egypt.',
            ],
            default => [
                'title' => 'NUTRITION SHOP — Strength Starts Here | Original Supplements Store in Egypt',
                'description' => 'Buy 100% original Whey Protein, Creatine, Mass Gainers, Pre-Workout, Fat Burners, Vitamins, SARMs & Peptides in Egypt. Best EGP prices, Cash on Delivery & 24–48h fast shipping.',
            ],
        };

        $orgSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'NUTRITION SHOP',
            'alternateName' => 'nutritionshop4me',
            'url' => $baseUrl,
            'logo' => $baseUrl.'/images/brand/logo.png',
            'telephone' => '+20 122 828 8658',
            'address' => [
                '@type' => 'PostalAddress',
                'addressCountry' => 'EG',
            ],
        ];

        $webSiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'NUTRITION SHOP',
            'url' => $baseUrl,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $baseUrl.'/shop?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];

        return view('app', [
            'seo' => [
                'title' => $pageMeta['title'],
                'description' => $pageMeta['description'],
                'canonical' => $baseUrl.($path === '/' ? '/' : $path),
                'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
                'og_type' => 'website',
                'og_image' => $baseUrl.'/images/studio/banner-flagship-stack.jpg',
                'schemas' => [$orgSchema, $webSiteSchema],
                'ssr_heading' => 'NUTRITION SHOP — Strength Starts Here',
                'ssr_body' => $pageMeta['description'],
            ],
        ]);
    }

    private function renderProductView(Product $product, string $baseUrl): View
    {
        $url = "{$baseUrl}/product/{$product->slug}";
        $img = $this->absoluteImage($product->display_image, $baseUrl);
        $desc = trim(strip_tags((string) ($product->short_description ?: "Buy original {$product->name} by {$product->brand} in Egypt at ".number_format($product->price, 0).' EGP with fast Cash on Delivery shipping.')));

        $productSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'image' => array_map(fn ($g) => $this->absoluteImage($g, $baseUrl), $product->display_gallery ?: [$product->display_image]),
            'description' => $desc,
            'sku' => 'NS-'.($product->wp_id ?? $product->id),
            'brand' => [
                '@type' => 'Brand',
                'name' => $product->brand ?: 'NUTRITION SHOP',
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'priceCurrency' => 'EGP',
                'price' => number_format($product->price, 2, '.', ''),
                'availability' => $product->stock > 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => 'NUTRITION SHOP',
                ],
            ],
            'aggregateRating' => [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) ($product->rating ?: '4.8'),
                'reviewCount' => (string) max(1, (int) ($product->reviews_count ?: 18)),
            ],
        ];

        $breadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_filter([
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseUrl.'/'],
                $product->category ? [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $product->category->name,
                    'item' => "{$baseUrl}/categories/{$product->category->slug}",
                ] : null,
                [
                    '@type' => 'ListItem',
                    'position' => $product->category ? 3 : 2,
                    'name' => $product->name,
                    'item' => $url,
                ],
            ])),
        ];

        return view('app', [
            'seo' => [
                'title' => "{$product->name} — ".number_format($product->price, 0).' EGP | NUTRITION SHOP Egypt',
                'description' => mb_substr($desc, 0, 160),
                'canonical' => $url,
                'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
                'og_type' => 'product',
                'og_image' => $img,
                'product_price' => number_format($product->price, 2, '.', ''),
                'product_currency' => 'EGP',
                'schemas' => [$productSchema, $breadcrumbs],
                'ssr_heading' => $product->name,
                'ssr_body' => $desc.' — Price: '.number_format($product->price, 0).' EGP.',
            ],
        ]);
    }

    private function renderCategoryView(Category $category, string $baseUrl): View
    {
        $url = "{$baseUrl}/categories/{$category->slug}";
        $img = $this->absoluteImage($category->display_image, $baseUrl);
        $desc = trim((string) ($category->description ?: "Shop 100% original {$category->name} supplements in Egypt with fast delivery and Cash on Delivery at NUTRITION SHOP."));

        $itemList = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => "{$category->name} — NUTRITION SHOP Egypt",
            'url' => $url,
            'description' => $desc,
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $category->products->count(),
                'itemListElement' => $category->products->values()->map(fn ($p, $idx) => [
                    '@type' => 'ListItem',
                    'position' => $idx + 1,
                    'url' => "{$baseUrl}/product/{$p->slug}",
                    'name' => $p->name,
                ])->all(),
            ],
        ];

        $breadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseUrl.'/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Categories', 'item' => $baseUrl.'/categories'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $category->name, 'item' => $url],
            ],
        ];

        return view('app', [
            'seo' => [
                'title' => "{$category->name} ({$category->name_ar}) in Egypt | NUTRITION SHOP",
                'description' => mb_substr($desc, 0, 160),
                'canonical' => $url,
                'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
                'og_type' => 'website',
                'og_image' => $img,
                'schemas' => [$itemList, $breadcrumbs],
                'ssr_heading' => $category->name,
                'ssr_body' => $desc,
            ],
        ]);
    }

    /**
     * Dynamic XML Sitemap with Google Images support
     */
    public function sitemap(Request $request): Response
    {
        $baseUrl = $this->baseUrl($request);
        $categories = Category::query()->orderBy('sort_order')->get();
        $products = Product::query()->where('is_active', true)->orderByDesc('updated_at')->get();

        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';

        $staticPages = [
            ['loc' => '/', 'priority' => '1.0', 'freq' => 'daily'],
            ['loc' => '/shop', 'priority' => '0.9', 'freq' => 'daily'],
            ['loc' => '/categories', 'priority' => '0.9', 'freq' => 'weekly'],
            ['loc' => '/stack-builder', 'priority' => '0.8', 'freq' => 'weekly'],
            ['loc' => '/track-order', 'priority' => '0.6', 'freq' => 'monthly'],
            ['loc' => '/contact', 'priority' => '0.7', 'freq' => 'monthly'],
        ];

        foreach ($staticPages as $sp) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>'.e($baseUrl.$sp['loc']).'</loc>';
            $xml[] = '    <changefreq>'.$sp['freq'].'</changefreq>';
            $xml[] = '    <priority>'.$sp['priority'].'</priority>';
            $xml[] = '  </url>';
        }

        foreach ($categories as $cat) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>'.e("{$baseUrl}/categories/{$cat->slug}").'</loc>';
            $xml[] = '    <lastmod>'.optional($cat->updated_at)->toAtomString().'</lastmod>';
            $xml[] = '    <changefreq>weekly</changefreq>';
            $xml[] = '    <priority>0.85</priority>';
            if ($cat->display_image) {
                $xml[] = '    <image:image><image:loc>'.e($this->absoluteImage($cat->display_image, $baseUrl)).'</image:loc><image:title>'.e($cat->name).'</image:title></image:image>';
            }
            $xml[] = '  </url>';
        }

        foreach ($products as $prod) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>'.e("{$baseUrl}/product/{$prod->slug}").'</loc>';
            $xml[] = '    <lastmod>'.optional($prod->updated_at)->toAtomString().'</lastmod>';
            $xml[] = '    <changefreq>weekly</changefreq>';
            $xml[] = '    <priority>0.8</priority>';
            if ($prod->display_image) {
                $xml[] = '    <image:image><image:loc>'.e($this->absoluteImage($prod->display_image, $baseUrl)).'</image:loc><image:title>'.e($prod->name).'</image:title></image:image>';
            }
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
