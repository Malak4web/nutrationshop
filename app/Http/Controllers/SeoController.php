<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    /**
     * Legacy WordPress product slugs mapped to current canonical Laravel slugs.
     *
     * @var array<string, string>
     */
    private const LEGACY_PRODUCT_SLUG_MAP = [
        'azgard-whey-isolate-2-270-kg-70-servings' => 'azgard-whey-isolate-227-kg-70-servings',
        'azgard-whey-protein-2-270-kg-65-scoop' => 'azgard-100-whey-protein-227-kg-65-servings',
        'nutriversum-pure-gainer-pro-5-kg-33-serv' => 'nutriversum-pure-gainer-pro-5-kg-66-servings',
        'muscletech-mass-tech-extreme-2000-5-44-kg' => 'muscletech-mass-tech-extreme-2000-544-kg',
        'nitro-mass-gainer' => 'global-pharma-nitro-mass-gainer-7-kg',
        'total-war-pre-work-out-30-scoop' => 'total-war-pre-workout-30-scoops',
        'marvelous-arginine-300g' => 'marvelous-arginine-300g-75-servings',
        'creapure-vertex-nutrition-crea-v-150g-30-scoop' => 'creapure-vertex-nutrition-crea-v-150g-30-scoops',
        'run-alone-pure-creatine-300g-60-serv' => 'run-alone-pure-creatine-300g-60-servings',
        'vertex-whey-protein-1-kg-30-serving' => 'vertex-whey-protein-1-kg-28-servings',
        'yava-labs-eaa-complex-essential-amino-acids-34serv-300g' => 'yava-labs-eaa-complex-essential-amino-acids-300g-34-serv',
        'meditech-testolone-50-tablet-x-10-mg-rad-140' => 'meditech-testolone-rad-140-50-tabs-10-mg',
        'nutrobal-mk677-cooper-120-capsules-10-mg' => 'mk-677-nutrobal-cooper-120-capsules-10-mg',
        'vertex-nutrition-the-myth-2-4kg-16-servings-chocolate' => 'vertex-nutrition-the-myth-24-kg-16-servings-chocolate',
        'mhp-xpel-20-serv-80-caps' => 'mhp-xpel-herbal-diuretic-80-caps-20-servings',
        'run-alone-carb-run' => 'run-alone-carb-run-15-kg-50-servings',
        'nutriversum-iso-pro-80-scoop-2kg-milk-choco' => 'nutriversum-iso-pro-1-kg-40-servings',
        'vertex-omega-3-60-softgel' => 'vertex-omega-3-60-softgels',
        'ostarine-mk2866-ostarine-10-mg-120-caps' => 'ostarine-mk-2866-cooper-120-caps-10-mg',
        'cooper-pharma-sarms-testolone-rad-140' => 'cooper-pharma-rad-140-testolone-120-caps',
        'zoomlabs-omega-3-epa-dha-30-servings-90-pearls' => 'zoomlabs-omega-3-epa-dha-90-pearls-30-serv',
        'enhanced-athlete-testolone-rad-140' => 'enhanced-athlete-testolone-rad-140-60-caps',
        'thunder-gain-challenger-nutrition-5-5kg' => 'thunder-gain-challenger-nutrition-55-kg',
        'liv-52-ds-90-tablets' => 'himalaya-liv52-ds-90-tablets',
        'vertex-multi-v-60-tablets-60serv' => 'vertex-multi-v-60-tablets-60-servings',
        'universal-animal-cuts-42-serv-42-packs' => 'universal-animal-cuts-42-packs',
    ];

    /**
     * WooCommerce noise query parameters that should 301 redirect to the clean canonical URL.
     *
     * @var list<string>
     */
    private const LEGACY_NOISE_QUERY_KEYS = [
        'add-to-cart',
        'add_to_wishlist',
        'remove_item',
        'per_row',
        'shop_view',
        'per_page',
        'orderby',
    ];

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
     * Return 410 Gone for obsolete WordPress system/spam URLs.
     */
    public function gone(): Response
    {
        return response('Gone', 410, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /**
     * 301 Permanent Redirect for legacy WooCommerce /product-category/{slug}
     */
    public function redirectLegacyCategory(string $slug): RedirectResponse
    {
        $slugMap = [
            'amino' => 'amino',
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
            'peptides' => 'retatrutide',
            'retatrutide' => 'retatrutide',
            'vitamins' => 'vitamins',
            'testosterone-booster' => 'testosterone-booster',
        ];

        $firstSegment = strtolower(explode('/', trim($slug, '/'))[0] ?? '');
        $target = $slugMap[$firstSegment] ?? $firstSegment;

        if ($target !== '' && Category::query()->where('slug', $target)->exists()) {
            return redirect("/categories/{$target}", 301);
        }

        return redirect('/categories', 301);
    }

    /**
     * 301 Permanent Redirect for legacy WooCommerce /product-tag/{slug}
     */
    public function redirectLegacyTag(string $slug): RedirectResponse
    {
        $normalized = strtolower(explode('/', trim($slug, '/'))[0] ?? '');
        $categorySlug = $this->inferCategorySlugFromText($normalized);

        if ($categorySlug && Category::query()->where('slug', $categorySlug)->exists()) {
            return redirect("/categories/{$categorySlug}", 301);
        }

        return redirect('/shop', 301);
    }

    /**
     * Infer the closest active category slug from a discontinued legacy product or tag slug.
     */
    private function inferCategorySlugFromText(string $slug): ?string
    {
        $rules = [
            'sarms' => ['sarm', 'mk-677', 'mk677', 'mk-2866', 'mk2866', 'rad-140', 'rad140', 'ostarine', 'ostamuscle', 'ligandrol', 'cardarine', 'superdrol', 'testolone', 'ibutamoren', 'ibutrmoren', 'growth-hormone'],
            'retatrutide' => ['retatrutide', 'peptide', 'zphc'],
            'creatine' => ['creatine', 'creapure'],
            'mass-gainer' => ['mass', 'gainer', 'gain-add', 'serious-mass', 'thunder-gain', 'carb-run'],
            'whey-protein' => ['whey', 'iso-add', 'iso-juice', 'iso-pro', 'nitrotech', 'beef-isolate', 'hydropure', 'shadowhey', 'protein'],
            'pre-work-out' => ['pre-work', 'prework', 'bloodguts', 'pump', 'igniter', 'moonstruck', 'xplode', 'total-war', 'experiment'],
            'amino' => ['amino', 'eaa', 'bcaa', 'citrulline', 'beta-alanine', 'glutamine', 'arginine'],
            'fat-burner' => ['fat-burner', 'carnitine', 'animal-cuts', 'lipo', 'xpel', 'cla', 'shred'],
            'testosterone-booster' => ['testosterone', 'vitrix', 'anabolic-test', 'testrol'],
            'vitamins' => ['vitamin', 'multi-mt', 'multi-v', 'omega', 'ashwagandha', 'liv-52', 'liv52'],
        ];

        foreach ($rules as $catSlug => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($slug, $keyword)) {
                    return $catSlug;
                }
            }
        }

        return null;
    }

    /**
     * Check whether the request contains legacy WooCommerce noise query parameters.
     */
    private function hasLegacyNoiseQuery(Request $request): bool
    {
        foreach (self::LEGACY_NOISE_QUERY_KEYS as $key) {
            if ($request->query->has($key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Render SPA with full Server-Side SEO Meta, Canonical, OG, JSON-LD & SSR fallback
     */
    public function render(Request $request): Response|RedirectResponse
    {
        $baseUrl = $this->baseUrl($request);
        $path = '/'.trim($request->path(), '/');
        if ($path === '//') {
            $path = '/';
        }

        // Product Detail Page + Legacy WooCommerce slug & ?add-to-cart= 301 handling
        if (preg_match('#^/product/([^/]+)$#', $path, $m)) {
            $requestedSlug = strtolower(urldecode($m[1]));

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

            if (! $product && isset(self::LEGACY_PRODUCT_SLUG_MAP[$requestedSlug])) {
                $mappedSlug = self::LEGACY_PRODUCT_SLUG_MAP[$requestedSlug];
                if (Product::query()->where('slug', $mappedSlug)->exists()) {
                    return redirect("/product/{$mappedSlug}", 301);
                }
            }

            if ($product) {
                if ($this->hasLegacyNoiseQuery($request)) {
                    return redirect("/product/{$product->slug}", 301);
                }

                return $this->renderProductView($product, $baseUrl);
            }

            // Discontinued legacy supplement product: 301 to closest category to preserve SEO equity
            $inferredCategory = $this->inferCategorySlugFromText($requestedSlug);
            if ($inferredCategory && Category::query()->where('slug', $inferredCategory)->exists()) {
                return redirect("/categories/{$inferredCategory}", 301);
            }

            return $this->renderNotFoundView($baseUrl, $path);
        }

        // Category Detail Page
        if (preg_match('#^/categories/([^/]+)$#', $path, $m)) {
            $catSlug = strtolower(urldecode($m[1]));
            $category = Category::query()
                ->with(['products' => fn ($q) => $q->where('is_active', true)->limit(24)])
                ->where('slug', $catSlug)
                ->first();

            if ($category) {
                if ($this->hasLegacyNoiseQuery($request)) {
                    return redirect("/categories/{$category->slug}", 301);
                }

                return $this->renderCategoryView($category, $baseUrl);
            }

            return $this->renderNotFoundView($baseUrl, $path);
        }

        // Admin & Private pages: noindex + X-Robots-Tag header
        if ($path === '/admin' || str_starts_with($path, '/admin/') || $path === '/wishlist') {
            return response()->view('app', [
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
            ], 200)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        // Core Public Pages (Home, Shop, Categories, Stack Builder, Track Order, Contact)
        $corePages = [
            '/' => [
                'title' => 'NUTRITION SHOP — Strength Starts Here | Original Supplements Store in Egypt',
                'description' => 'Buy 100% original Whey Protein, Creatine, Mass Gainers, Pre-Workout, Fat Burners, Vitamins, SARMs & Peptides in Egypt. Best EGP prices, Cash on Delivery & 24–48h fast shipping.',
            ],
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
        ];

        if (! isset($corePages[$path])) {
            return $this->renderNotFoundView($baseUrl, $path);
        }

        if ($this->hasLegacyNoiseQuery($request)) {
            return redirect($path, 301);
        }

        $pageMeta = $corePages[$path];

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

        return response()->view('app', [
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
        ], 200);
    }

    private function renderNotFoundView(string $baseUrl, string $path): Response
    {
        return response()->view('app', [
            'seo' => [
                'title' => 'Page Not Found — NUTRITION SHOP Egypt',
                'description' => 'The requested page could not be found. Browse 100% original supplements at NUTRITION SHOP Egypt.',
                'canonical' => $baseUrl.'/shop',
                'robots' => 'noindex, nofollow',
                'og_type' => 'website',
                'og_image' => $baseUrl.'/images/brand/logo.png',
                'schemas' => [],
                'ssr_heading' => 'Page Not Found',
                'ssr_body' => 'The requested page could not be found at '.$path.'.',
            ],
        ], 404)->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function renderProductView(Product $product, string $baseUrl): Response
    {
        $url = "{$baseUrl}/product/{$product->slug}";
        $img = $this->absoluteImage($product->display_image, $baseUrl);
        $rawDesc = trim(strip_tags((string) ($product->short_description ?: $product->description ?: '')));
        $brandName = trim((string) ($product->brand ?: 'NUTRITION SHOP'));
        $desc = $rawDesc !== ''
            ? $rawDesc
            : "Buy original {$product->name} by {$brandName} in Egypt at ".number_format($product->price, 0).' EGP with fast Cash on Delivery shipping.';
        $sku = 'NS-'.($product->wp_id ?? $product->id);
        $shippingValue = $product->price >= 2500 ? '0.00' : '75.00';

        $productSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'image' => array_map(fn ($g) => $this->absoluteImage($g, $baseUrl), $product->display_gallery ?: [$product->display_image]),
            'description' => $desc,
            'sku' => $sku,
            'mpn' => $sku,
            'brand' => [
                '@type' => 'Brand',
                'name' => $brandName,
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'priceCurrency' => 'EGP',
                'price' => number_format($product->price, 2, '.', ''),
                'priceValidUntil' => now()->addYear()->format('Y-m-d'),
                'availability' => $product->stock > 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => 'NUTRITION SHOP',
                ],
                'shippingDetails' => [
                    '@type' => 'OfferShippingDetails',
                    'shippingRate' => [
                        '@type' => 'MonetaryAmount',
                        'value' => $shippingValue,
                        'currency' => 'EGP',
                    ],
                    'shippingDestination' => [
                        '@type' => 'DefinedRegion',
                        'addressCountry' => 'EG',
                    ],
                    'deliveryTime' => [
                        '@type' => 'ShippingDeliveryTime',
                        'handlingTime' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 0,
                            'maxValue' => 1,
                            'unitCode' => 'DAY',
                        ],
                        'transitTime' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 1,
                            'maxValue' => 3,
                            'unitCode' => 'DAY',
                        ],
                    ],
                ],
                'hasMerchantReturnPolicy' => [
                    '@type' => 'MerchantReturnPolicy',
                    'applicableCountry' => 'EG',
                    'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                    'merchantReturnDays' => 14,
                    'returnMethod' => 'https://schema.org/ReturnByMail',
                    'returnFees' => 'https://schema.org/FreeReturn',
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

        return response()->view('app', [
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
        ], 200);
    }

    private function renderCategoryView(Category $category, string $baseUrl): Response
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

        return response()->view('app', [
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
        ], 200);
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
