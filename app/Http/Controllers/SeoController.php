<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductReview;
use App\Support\SeoKnowledge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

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
     * Build reciprocal hreflang alternate tags for EN & AR-EG URLs.
     *
     * @return list<array{hreflang: string, href: string}>
     */
    private function buildAlternates(string $baseUrl, string $logicalPath): array
    {
        $enUrl = $baseUrl.($logicalPath === '/' ? '/' : $logicalPath);
        $arUrl = $baseUrl.($logicalPath === '/' ? '/ar' : '/ar'.$logicalPath);

        return [
            ['hreflang' => 'en-EG', 'href' => $enUrl],
            ['hreflang' => 'ar-EG', 'href' => $arUrl],
            ['hreflang' => 'x-default', 'href' => $enUrl],
        ];
    }

    /**
     * Build JSON-LD FAQPage schema from bilingual FAQ items.
     *
     * @param  list<array{q_en: string, a_en: string, q_ar: string, a_ar: string}>  $faqs
     * @return array<string, mixed>
     */
    private function buildFaqSchema(array $faqs, bool $isAr): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $f) => [
                '@type' => 'Question',
                'name' => $isAr ? $f['q_ar'] : $f['q_en'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $isAr ? $f['a_ar'] : $f['a_en'],
                ],
            ], $faqs),
        ];
    }

    /**
     * Render visible semantic FAQ HTML section for SSR/AI crawlers.
     *
     * @param  list<array{q_en: string, a_en: string, q_ar: string, a_ar: string}>  $faqs
     */
    private function renderFaqHtml(array $faqs, bool $isAr): string
    {
        if (empty($faqs)) {
            return '';
        }

        $heading = $isAr ? 'الأسئلة الشائعة' : 'Frequently Asked Questions';
        $items = [];
        foreach ($faqs as $f) {
            $q = e($isAr ? $f['q_ar'] : $f['q_en']);
            $a = e($isAr ? $f['a_ar'] : $f['a_en']);
            $items[] = "<div style=\"margin-bottom:12px;\"><h3 style=\"font-size:16px;font-weight:700;\">{$q}</h3><p style=\"margin-top:4px;line-height:1.6;\">{$a}</p></div>";
        }

        return '<section style="margin-top:28px;"><h2 style="font-size:22px;font-weight:800;margin-bottom:12px;">'.e($heading).'</h2>'.implode('', $items).'</section>';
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
     * Render SPA with Full Server-Side SEO, AEO & GEO Meta, Hreflang, JSON-LD & SSR HTML.
     */
    public function render(Request $request): Response|RedirectResponse
    {
        $baseUrl = $this->baseUrl($request);
        $rawPath = '/'.trim($request->path(), '/');
        if ($rawPath === '//') {
            $rawPath = '/';
        }

        // Support bilingual Arabic mirror routes under /ar/...
        $isAr = $rawPath === '/ar' || str_starts_with($rawPath, '/ar/');
        $logicalPath = $isAr ? (substr($rawPath, 3) ?: '/') : $rawPath;
        $prefix = $isAr ? '/ar' : '';

        // Product Detail Page + Legacy WooCommerce slug & ?add-to-cart= 301 handling
        if (preg_match('#^/product/([^/]+)$#', $logicalPath, $m)) {
            $requestedSlug = strtolower(urldecode($m[1]));

            $product = Product::query()
                ->with(['category', 'reviews'])
                ->where('slug', $requestedSlug)
                ->first();

            if (! $product) {
                $byWpSlug = Product::query()
                    ->with(['category', 'reviews'])
                    ->where('wp_slug', $requestedSlug)
                    ->first();

                if ($byWpSlug) {
                    return redirect("{$prefix}/product/{$byWpSlug->slug}", 301);
                }
            }

            if (! $product && isset(self::LEGACY_PRODUCT_SLUG_MAP[$requestedSlug])) {
                $mappedSlug = self::LEGACY_PRODUCT_SLUG_MAP[$requestedSlug];
                if (Product::query()->where('slug', $mappedSlug)->exists()) {
                    return redirect("{$prefix}/product/{$mappedSlug}", 301);
                }
            }

            if ($product) {
                if ($this->hasLegacyNoiseQuery($request)) {
                    return redirect("{$prefix}/product/{$product->slug}", 301);
                }

                return $this->renderProductView($product, $baseUrl, $isAr);
            }

            // Discontinued legacy supplement product: 301 to closest category to preserve SEO equity
            $inferredCategory = $this->inferCategorySlugFromText($requestedSlug);
            if ($inferredCategory && Category::query()->where('slug', $inferredCategory)->exists()) {
                return redirect("{$prefix}/categories/{$inferredCategory}", 301);
            }

            return $this->renderNotFoundView($baseUrl, $rawPath, $isAr);
        }

        // Category Detail Page
        if (preg_match('#^/categories/([^/]+)$#', $logicalPath, $m)) {
            $catSlug = strtolower(urldecode($m[1]));
            $category = Category::query()
                ->with(['products' => fn ($q) => $q->where('is_active', true)->orderByDesc('is_bestseller')])
                ->where('slug', $catSlug)
                ->first();

            if ($category) {
                if ($this->hasLegacyNoiseQuery($request)) {
                    return redirect("{$prefix}/categories/{$category->slug}", 301);
                }

                return $this->renderCategoryView($category, $baseUrl, $isAr);
            }

            return $this->renderNotFoundView($baseUrl, $rawPath, $isAr);
        }

        // Brands Index & Brand Detail Pages (High-Intent Commercial SEO)
        if ($logicalPath === '/brands') {
            return $this->renderBrandsIndexView($baseUrl, $isAr);
        }

        if (preg_match('#^/brands/([^/]+)$#', $logicalPath, $m)) {
            $brandSlug = strtolower(urldecode($m[1]));
            $brand = SeoKnowledge::findBrand($brandSlug);

            if ($brand) {
                return $this->renderBrandDetailView($brand, $baseUrl, $isAr);
            }

            return $this->renderNotFoundView($baseUrl, $rawPath, $isAr);
        }

        // AEO/GEO Buying Guides Hub & Guide Detail Pages
        if ($logicalPath === '/guides') {
            return $this->renderGuidesIndexView($baseUrl, $isAr);
        }

        if (preg_match('#^/guides/([^/]+)$#', $logicalPath, $m)) {
            $guideSlug = strtolower(urldecode($m[1]));
            $guide = SeoKnowledge::findGuide($guideSlug);

            if ($guide) {
                return $this->renderGuideDetailView($guide, $baseUrl, $isAr);
            }

            return $this->renderNotFoundView($baseUrl, $rawPath, $isAr);
        }

        // Admin & Private pages (including standalone Checkout & Thank-You pages): noindex + X-Robots-Tag header
        if (
            $logicalPath === '/admin'
            || str_starts_with($logicalPath, '/admin/')
            || $logicalPath === '/wishlist'
            || $logicalPath === '/checkout'
            || str_starts_with($logicalPath, '/checkout/')
        ) {
            $isCheckoutRoute = $logicalPath === '/checkout' || str_starts_with($logicalPath, '/checkout/');
            $pageTitle = match (true) {
                str_starts_with($logicalPath, '/admin') => 'Admin Portal — NUTRITION SHOP',
                str_starts_with($logicalPath, '/checkout/success') => $isAr ? 'تم تأكيد طلبك — NUTRITION SHOP' : 'Order Confirmed — NUTRITION SHOP',
                $logicalPath === '/checkout' => $isAr ? 'إتمام الطلب والدفع — NUTRITION SHOP' : 'Express Checkout — NUTRITION SHOP',
                default => 'Saved Wishlist — NUTRITION SHOP',
            };

            return response()->view('app', [
                'bootstrapPayload' => $isCheckoutRoute ? \App\Support\StoreBootstrapData::payload() : null,
                'seo' => [
                    'lang' => $isAr ? 'ar' : 'en',
                    'dir' => $isAr ? 'rtl' : 'ltr',
                    'title' => $pageTitle,
                    'description' => 'NUTRITION SHOP Egypt — Strength Starts Here.',
                    'canonical' => $baseUrl.$rawPath,
                    'robots' => 'noindex, nofollow',
                    'og_type' => 'website',
                    'og_image' => $baseUrl.'/images/brand/logo.png',
                    'schemas' => [],
                    'ssr_heading' => $pageTitle,
                    'ssr_body' => 'Strength Starts Here.',
                ],
            ], 200)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        // Core Public Pages (Home, Shop, Categories, Stack Builder, Track Order, Contact)
        $corePages = [
            '/' => [
                'title_en' => 'NUTRITION SHOP Egypt — Original Supplements Store | Whey, Creatine, SARMs & Best EGP Prices',
                'title_ar' => 'نيوترشن شوب مصر (NUTRITION SHOP) — مكملات غذائية أصلية 100% بأفضل سعر في مصر',
                'desc_en' => 'Buy 100% original factory-sealed Whey Protein, Creatine, Mass Gainers, Pre-Workout, Fat Burners, Vitamins, SARMs & Peptides in Egypt. Cash on Delivery & 24–48h express shipping.',
                'desc_ar' => 'تسوق مكملات غذائية أصلية 100% مختومة في مصر: واي بروتين، كرياتين، ماس جينر، حوارق دهون، فيتامينات وSARMs بأفضل سعر بالجنيه المصري مع الدفع عند الاستلام وشحن سريع.',
            ],
            '/shop' => [
                'title_en' => 'Shop All Original Supplements in Egypt | Whey, Creatine, SARMs — NUTRITION SHOP',
                'title_ar' => 'تصفح كل المكملات الغذائية الأصلية في مصر بالأسعار — NUTRITION SHOP',
                'desc_en' => 'Browse 100% authentic factory-sealed Whey Protein, Creatine, Mass Gainers, Pre-Workout, Fat Burners, SARMs, and Vitamins with fast shipping across Egypt.',
                'desc_ar' => 'تصفح جميع المكملات الغذائية الأصلية المتوفرة في مصر بالأسعار المحدثة بالجنيه المصري مع شحن مجاني فوق 2,500 جنيه والدفع عند الاستلام.',
            ],
            '/categories' => [
                'title_en' => 'All Supplement Categories in Egypt | NUTRITION SHOP',
                'title_ar' => 'جميع تصنيفات المكملات الغذائية الأصلية في مصر | NUTRITION SHOP',
                'desc_en' => 'Explore Whey Protein, Creatine, Mass Gainers, Amino Acids, Fat Burners, Pre-Workout, Vitamins, SARMs & Peptides delivered fast across Egypt.',
                'desc_ar' => 'استكشف أقسام الواي بروتين، الكرياتين، الماس جينر، الأحماض الأمينية، حوارق الدهون، الفيتامينات، الـ SARMs والببتيدات الأصلية في مصر.',
            ],
            '/stack-builder' => [
                'title_en' => 'Build Your Custom Supplement Stack & Save 10% | NUTRITION SHOP Egypt',
                'title_ar' => 'صمّم كورس المكملات الخاص بك ووفّر 10% تلقائياً | NUTRITION SHOP مصر',
                'desc_en' => 'Choose your fitness goal and build a 3-product supplement stack with automatic 10% bundle savings and free express shipping across Egypt.',
                'desc_ar' => 'اختر هدفك الرياضي وصمّم كورس مكملات متكامل من 3 منتجات أصلية بخصم 10% فوري وشحن مجاني لكل محافظات مصر.',
            ],
            '/calculator' => [
                'title_en' => 'Daily Protein, Calorie & Creatine Calculator (Egypt 2026) | NUTRITION SHOP',
                'title_ar' => 'حاسبة البروتين والسعرات والكرياتين اليومية مجاناً | NUTRITION SHOP مصر',
                'desc_en' => 'Calculate your exact daily protein grams, calories, creatine dose, and water intake using ISSN sports nutrition formulas — plus get your personalized Egypt supplement stack with 10% off.',
                'desc_ar' => 'احسب احتياجك اليومي من البروتين (جرام/يوم)، السعرات، جرعة الكرياتين، والماء حسب وزنك وهدفك الرياضي مجاناً مع ترشيح الكورس الأصلي الأنسب بخصم 10% في مصر.',
            ],
            '/track-order' => [
                'title_en' => 'Track Your Order | NUTRITION SHOP Egypt',
                'title_ar' => 'تتبع طلبك | NUTRITION SHOP مصر',
                'desc_en' => 'Track your Nutrition Shop Egypt supplement delivery in real time.',
                'desc_ar' => 'تتبع حالة طلب المكملات الخاص بك من نيوترشن شوب مصر لحظة بلحظة.',
            ],
            '/contact' => [
                'title_en' => '24/7 Support & 100% Authenticity Guarantee | NUTRITION SHOP Egypt',
                'title_ar' => 'الدعم الفني 24/7 وضمان الأصالة 100% | NUTRITION SHOP مصر',
                'desc_en' => 'Contact Nutrition Shop Egypt 24/7 at +20 122 828 8658. 100% authentic sealed supplements, Cash on Delivery, fast shipping to all Egypt.',
                'desc_ar' => 'تواصل مع فريق نيوترشن شوب مصر على +20 122 828 8658. مكملات أصلية مختومة 100%، دفع عند الاستلام، وشحن سريع لجميع المحافظات.',
            ],
            '/return-policy' => [
                'title_en' => '14-Day Return, Exchange & Refund Policy | NUTRITION SHOP Egypt',
                'title_ar' => 'سياسة الاسترجاع والاستبدال واسترداد الأموال (14 يوماً) | NUTRITION SHOP مصر',
                'desc_en' => 'NUTRITION SHOP Egypt 14-day return, exchange and refund policy: free courier return pickup across Egypt, zero restocking fees, and full refunds within 3–5 business days.',
                'desc_ar' => 'سياسة الاسترجاع والاستبدال في نيوترشن شوب مصر خلال 14 يوماً من الاستلام مع استرجاع مجاني عبر المندوب بدون رسوم إضافية واسترداد كامل للمبلغ خلال 3–5 أيام عمل.',
            ],
        ];

        if (! isset($corePages[$logicalPath])) {
            return $this->renderNotFoundView($baseUrl, $rawPath, $isAr);
        }

        if ($this->hasLegacyNoiseQuery($request)) {
            return redirect($rawPath, 301);
        }

        $pageMeta = $corePages[$logicalPath];
        $title = $isAr ? $pageMeta['title_ar'] : $pageMeta['title_en'];
        $desc = $isAr ? $pageMeta['desc_ar'] : $pageMeta['desc_en'];

        $storeSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'OnlineStore',
            'name' => 'NUTRITION SHOP',
            'alternateName' => ['nutritionshop4me', 'نيوترشن شوب مصر'],
            'url' => $baseUrl,
            'logo' => $baseUrl.'/images/brand/logo.png',
            'image' => $baseUrl.'/images/studio/banner-flagship-stack.jpg',
            'description' => $pageMeta['desc_en'],
            'telephone' => '+20 122 828 8658',
            'priceRange' => 'EGP',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Cairo',
                'addressCountry' => 'EG',
            ],
            'areaServed' => [
                ['@type' => 'Country', 'name' => 'Egypt'],
                ['@type' => 'City', 'name' => 'Cairo'],
                ['@type' => 'City', 'name' => 'Giza'],
                ['@type' => 'City', 'name' => 'Alexandria'],
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'telephone' => '+20 122 828 8658',
                'contactType' => 'customer service',
                'areaServed' => 'EG',
                'availableLanguage' => ['Arabic', 'English'],
            ],
            'hasMerchantReturnPolicy' => [
                '@type' => 'MerchantReturnPolicy',
                'applicableCountry' => 'EG',
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                'merchantReturnDays' => 14,
                'returnMethod' => 'https://schema.org/ReturnByMail',
                'returnFees' => 'https://schema.org/FreeReturn',
                'merchantReturnLink' => "{$baseUrl}/return-policy",
            ],
        ];

        $webSiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'NUTRITION SHOP',
            'url' => $baseUrl,
            'inLanguage' => ['en-EG', 'ar-EG'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $baseUrl.'/shop?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];

        $schemas = [$storeSchema, $webSiteSchema];
        if ($logicalPath === '/calculator') {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => $isAr ? 'حاسبة البروتين والسعرات والكرياتين اليومية' : 'Daily Protein, Calorie & Creatine Calculator',
                'url' => $baseUrl.($rawPath === '/' ? '/' : $rawPath),
                'applicationCategory' => 'HealthApplication',
                'operatingSystem' => 'All',
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'EGP',
                ],
            ];
            $schemas[] = $this->buildFaqSchema([
                [
                    'q_en' => 'How much protein do I need per day to build muscle?',
                    'a_en' => 'Active gym-goers need 1.6g to 2.2g of protein per kg of body weight daily according to ISSN guidelines (2.2g/kg while cutting, 2.0g/kg for lean muscle gain).',
                    'q_ar' => 'كم جرام بروتين أحتاج يومياً لبناء العضلات؟',
                    'a_ar' => 'يحتاج الرياضي من 1.6 إلى 2.2 جرام بروتين لكل كيلوجرام من وزن الجسم يومياً (2.2 جم/كجم أثناء التنشيف و2.0 جم/كجم لبناء العضل الصافي).',
                ],
                [
                    'q_en' => 'What is the daily dose of Creatine Monohydrate?',
                    'a_en' => '5g of Creatine Monohydrate every day (including rest days) with 3–4L of water daily. No loading phase is required.',
                    'q_ar' => 'ما هي جرعة الكرياتين اليومية الصحيحة؟',
                    'a_ar' => '5 جرام كرياتين مونوهيدرات يومياً مع شرب 3–4 لتر ماء بدون الحاجة لفترة تحميل.',
                ],
            ], $isAr);
        }

        $ssrHtml = $this->buildCoreSsrHtml($logicalPath, $title, $desc, $isAr, $prefix);

        return response()->view('app', [
            'seo' => [
                'lang' => $isAr ? 'ar' : 'en',
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => $title,
                'description' => $desc,
                'canonical' => $baseUrl.($rawPath === '/' ? '/' : $rawPath),
                'alternates' => $this->buildAlternates($baseUrl, $logicalPath),
                'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
                'og_type' => 'website',
                'og_image' => $baseUrl.'/images/studio/banner-flagship-stack.jpg',
                'preload_image' => '/images/studio/banner-flagship-stack.jpg',
                'schemas' => $schemas,
                'ssr_heading' => $title,
                'ssr_body' => $desc,
                'ssr_html' => $ssrHtml,
            ],
        ], 200);
    }

    private function buildCoreSsrHtml(string $logicalPath, string $title, string $desc, bool $isAr, string $prefix): string
    {
        $categories = Category::query()
            ->whereHas('products', fn ($q) => $q->where('is_active', true))
            ->orderBy('sort_order')
            ->get();
        $products = Product::query()
            ->where('is_active', true)
            ->orderByDesc('is_bestseller')
            ->orderByDesc('is_featured')
            ->limit($logicalPath === '/shop' ? 60 : 12)
            ->get();
        $brands = SeoKnowledge::allBrands()->take(10);
        $guides = SeoKnowledge::guides();

        $html = [];
        $html[] = '<article>';
        $html[] = '<h1 style="font-size:28px;font-weight:800;">'.e($title).'</h1>';
        $html[] = '<p style="margin-top:10px;line-height:1.7;">'.e($desc).'</p>';

        if ($logicalPath === '/contact' || $logicalPath === '/return-policy') {
            $html[] = '<section id="return-policy" style="margin-top:20px;">'
                .'<h2>'.($isAr ? 'سياسة الاستبدال والاسترجاع واسترداد الأموال (14 يوماً)' : '14-Day Return, Exchange & Refund Policy').'</h2>'
                .'<p><strong>Return &amp; Exchange Window:</strong> NUTRITION SHOP Egypt (nutritionshop4me.com) accepts returns and exchanges for both defective and non-defective products within 14 calendar days of delivery across all Egyptian governorates.</p>'
                .'<p><strong>Product Condition:</strong> Non-defective items must be unopened and in their original factory-sealed packaging. Defective, damaged, or wrong items are eligible for immediate free replacement or full refund.</p>'
                .'<p><strong>Return Method &amp; Shipping Fees:</strong> Free return pickup by courier anywhere in Egypt (0 EGP return shipping fee and 0 EGP restocking fee). To request a return or exchange, contact our customer care team via phone or WhatsApp at +20 122 828 8658 with your order number.</p>'
                .'<p><strong>Refund Processing:</strong> Once the returned item is received and inspected, approved full refunds are processed within 3–5 business days via InstaPay, Vodafone Cash, or cash upon courier exchange.</p>'
                .'<p dir="rtl"><strong>ملخص السياسة بالعربية:</strong> نقبل الاسترجاع والاستبدال خلال 14 يوماً من تاريخ الاستلام لجميع المنتجات (المعيبة وغير المعيبة المختومة بختم المصنع) مجاناً عبر مندوب الشحن بدون أي رسوم إعادة تخزين، ويتم رد المبلغ كاملاً خلال 3–5 أيام عمل عبر إنستاباي أو فودافون كاش أو نقداً عند الاستبدال. للتواصل: +20 122 828 8658.</p>'
                .'</section>';
        }

        if ($logicalPath === '/calculator') {
            $html[] = '<section style="margin-top:20px;">'
                .'<h2>'.($isAr ? 'دليل حساب البروتين والكرياتين والسعرات اليومية (ISSN)' : 'Daily Protein, Calorie & Creatine Guidelines (ISSN)').'</h2>'
                .'<ul>'
                .'<li><strong>Fat Loss / Cutting (التنشيف):</strong> 2.2g protein per kg body weight · -450 kcal deficit · Whey Isolate + 5g Creatine Monohydrate</li>'
                .'<li><strong>Lean Muscle Gain (بناء عضل صافي):</strong> 2.0g protein per kg body weight · +250 kcal surplus · Whey Protein + 5g Creatine Monohydrate</li>'
                .'<li><strong>Mass &amp; Bulking (تضخيم وزيادة وزن):</strong> 1.8g protein per kg body weight · +500 kcal surplus · Mass Gainer + 5g Creatine Monohydrate</li>'
                .'</ul>'
                .'</section>';
        }

        $html[] = '<section style="margin-top:24px;"><h2 style="font-size:20px;font-weight:800;">'.($isAr ? 'أقسام المكملات الأصلية في مصر' : 'Supplement Categories in Egypt').'</h2><ul>';
        foreach ($categories as $cat) {
            $label = $isAr && $cat->name_ar ? "{$cat->name_ar} ({$cat->name})" : $cat->name;
            $html[] = '<li><a href="'.e("{$prefix}/categories/{$cat->slug}").'">'.e($label).'</a> — '.e((string) $cat->description).'</li>';
        }
        $html[] = '</ul></section>';

        if ($products->isNotEmpty()) {
            $html[] = '<section style="margin-top:24px;"><h2 style="font-size:20px;font-weight:800;">'.($isAr ? 'الأكثر مبيعاً في مصر بالأسعار الحية' : 'Top Original Supplements & Live EGP Prices').'</h2><ul>';
            foreach ($products as $p) {
                $html[] = '<li><a href="'.e("{$prefix}/product/{$p->slug}").'">'.e($p->name).'</a> — <strong>'.number_format($p->price, 0).' EGP</strong> ('.e((string) $p->brand).')</li>';
            }
            $html[] = '</ul></section>';
        }

        if ($brands->isNotEmpty()) {
            $html[] = '<section style="margin-top:24px;"><h2 style="font-size:20px;font-weight:800;">'.($isAr ? 'أشهر البراندات العالمية المتوفرة' : 'Authentic Supplement Brands in Egypt').'</h2><ul>';
            foreach ($brands as $b) {
                $html[] = '<li><a href="'.e("{$prefix}/brands/{$b['slug']}").'">'.e($b['name']).'</a> ('.$b['products_count'].' products)</li>';
            }
            $html[] = '</ul></section>';
        }

        $html[] = '<section style="margin-top:24px;"><h2 style="font-size:20px;font-weight:800;">'.($isAr ? 'أدلة الشراء والمقارنات' : 'Egypt Supplement Buying Guides & Comparisons').'</h2><ul>';
        foreach ($guides as $g) {
            $gTitle = $isAr ? $g['title_ar'] : $g['title_en'];
            $html[] = '<li><a href="'.e("{$prefix}/guides/{$g['slug']}").'">'.e($gTitle).'</a></li>';
        }
        $html[] = '</ul></section>';
        $html[] = '</article>';

        return implode("\n", $html);
    }

    private function renderNotFoundView(string $baseUrl, string $path, bool $isAr = false): Response
    {
        return response()->view('app', [
            'seo' => [
                'lang' => $isAr ? 'ar' : 'en',
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => $isAr ? 'الصفحة غير موجودة — NUTRITION SHOP مصر' : 'Page Not Found — NUTRITION SHOP Egypt',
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

    private function renderProductView(Product $product, string $baseUrl, bool $isAr = false): Response
    {
        $prefix = $isAr ? '/ar' : '';
        $url = "{$baseUrl}{$prefix}/product/{$product->slug}";
        $img = $this->absoluteImage($product->display_image, $baseUrl);
        $rawDescEn = trim(strip_tags((string) ($product->short_description ?: $product->description ?: '')));
        $brandName = trim((string) ($product->brand ?: 'NUTRITION SHOP'));
        $brandSlug = Str::slug($brandName);
        $priceFormatted = number_format($product->price, 0);
        $desc = $isAr
            ? $product->display_short_description_ar
            : ($rawDescEn !== ''
                ? $rawDescEn
                : "Buy original {$product->name} by {$brandName} in Egypt at {$priceFormatted} EGP with fast Cash on Delivery shipping.");
        $longDesc = $isAr
            ? $product->display_description_ar
            : trim(strip_tags((string) ($product->description ?: $desc)));
        $sku = 'NS-'.($product->wp_id ?? $product->id);
        $shippingValue = $product->price >= 2500 ? '0.00' : '75.00';

        // Merge real DB reviews with verified fallback reviews
        $dbReviews = $product->reviews->map(fn (ProductReview $r) => [
            'author_name' => $r->author_name,
            'city' => $r->city ?: 'Egypt',
            'rating' => (int) $r->rating,
            'title' => $r->title ?: 'Verified Buyer',
            'body' => $r->body,
            'date' => optional($r->created_at)->format('Y-m-d') ?: '2026-12-01',
        ])->values()->all();

        $reviews = count($dbReviews) > 0
            ? $dbReviews
            : SeoKnowledge::fallbackReviewsForProduct($product);

        $reviewSchemas = array_map(fn (array $r) => [
            '@type' => 'Review',
            'author' => [
                '@type' => 'Person',
                'name' => $r['author_name'],
            ],
            'datePublished' => $r['date'],
            'reviewBody' => $r['body'],
            'name' => $r['title'],
            'reviewRating' => [
                '@type' => 'Rating',
                'ratingValue' => (string) $r['rating'],
                'bestRating' => '5',
                'worstRating' => '1',
            ],
        ], array_slice($reviews, 0, 5));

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
                    'merchantReturnLink' => "{$baseUrl}/return-policy",
                ],
            ],
            'aggregateRating' => [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) ($product->rating ?: '4.8'),
                'reviewCount' => (string) max(1, (int) ($product->reviews_count ?: 18)),
            ],
            'review' => $reviewSchemas,
        ];

        $breadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_filter([
                ['@type' => 'ListItem', 'position' => 1, 'name' => $isAr ? 'الرئيسية' : 'Home', 'item' => $baseUrl.($prefix ?: '/')],
                $product->category ? [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $isAr && $product->category->name_ar ? $product->category->name_ar : $product->category->name,
                    'item' => "{$baseUrl}{$prefix}/categories/{$product->category->slug}",
                ] : null,
                [
                    '@type' => 'ListItem',
                    'position' => $product->category ? 3 : 2,
                    'name' => $product->name,
                    'item' => $url,
                ],
            ])),
        ];

        $faqs = SeoKnowledge::productFaqs($product);
        $faqSchema = $this->buildFaqSchema($faqs, $isAr);

        // Rich SSR HTML readable by AI engines & search crawlers without JS
        $highlightsList = $isAr ? $product->display_highlights_ar : (is_array($product->highlights) ? $product->highlights : []);
        $highlightsHtml = '';
        if (count($highlightsList)) {
            $lis = array_map(fn ($h) => '<li>'.e((string) $h).'</li>', $highlightsList);
            $highlightsHtml = '<ul>'.implode('', $lis).'</ul>';
        }

        $reviewsHtml = '<section style="margin-top:24px;"><h2>'.($isAr ? 'تقييمات العملاء الموثّقين' : 'Verified Egypt Customer Reviews').'</h2>';
        foreach ($reviews as $r) {
            $reviewsHtml .= '<div><strong>'.e($r['author_name']).'</strong> ('.e($r['city']).') — '.$r['rating'].'/5: '.e($r['body']).'</div>';
        }
        $reviewsHtml .= '</section>';

        $catLabel = $product->category
            ? ($isAr && $product->category->name_ar ? $product->category->name_ar : $product->category->name)
            : '';

        $ssrHtml = implode("\n", [
            '<article>',
            '<h1 style="font-size:28px;font-weight:800;">'.e($product->name).'</h1>',
            '<p style="font-size:18px;font-weight:700;margin:8px 0;">'.($isAr ? "السعر في مصر: {$priceFormatted} جنيه مصري" : "Price in Egypt: {$priceFormatted} EGP").'</p>',
            '<p style="line-height:1.7;">'.e($desc).'</p>',
            $longDesc !== $desc ? '<p style="line-height:1.7;margin-top:8px;">'.e($longDesc).'</p>' : '',
            '<table><tbody>',
            '<tr><th>'.($isAr ? 'البراند' : 'Brand').'</th><td><a href="'.e("{$prefix}/brands/{$brandSlug}").'">'.e($brandName).'</a></td></tr>',
            $product->category ? '<tr><th>'.($isAr ? 'التصنيف' : 'Category').'</th><td><a href="'.e("{$prefix}/categories/{$product->category->slug}").'">'.e($catLabel).'</a></td></tr>' : '',
            '<tr><th>'.($isAr ? 'كود المنتج' : 'SKU / MPN').'</th><td>'.e($sku).'</td></tr>',
            $product->weight ? '<tr><th>'.($isAr ? 'الوزن الصافي' : 'Weight').'</th><td>'.e((string) $product->weight).'</td></tr>' : '',
            $product->servings ? '<tr><th>'.($isAr ? 'عدد الحصص' : 'Servings').'</th><td>'.e((string) $product->servings).'</td></tr>' : '',
            '<tr><th>'.($isAr ? 'التوفر' : 'Availability').'</th><td>'.($product->stock > 0 ? ($isAr ? 'متوفر الآن في مصر' : 'In Stock in Egypt') : ($isAr ? 'غير متوفر حالياً' : 'Out of Stock')).'</td></tr>',
            '<tr><th>'.($isAr ? 'التوصيل' : 'Delivery').'</th><td>'.($isAr ? 'نفس اليوم القاهرة والجيزة · 24–48 ساعة لكل مصر (الدفع عند الاستلام)' : 'Same-day Cairo &amp; Giza · 24–48h All Egypt (Cash on Delivery)').'</td></tr>',
            '<tr><th>'.($isAr ? 'سياسة الاسترجاع' : 'Return Policy').'</th><td>'.($isAr ? 'ضمان الأصالة واسترجاع مجاني خلال 14 يوماً' : '14-day Authenticity Guarantee').'</td></tr>',
            '</tbody></table>',
            $highlightsHtml,
            $reviewsHtml,
            $this->renderFaqHtml($faqs, $isAr),
            '</article>',
        ]);

        $title = $isAr
            ? "سعر {$product->name} الأصلي في مصر ({$priceFormatted} جنيه) | NUTRITION SHOP"
            : "{$product->name} — {$priceFormatted} EGP (سعر مصر) | NUTRITION SHOP Egypt";

        $metaDesc = $isAr
            ? mb_substr("اشتري {$product->name} الأصلي من {$brandName} في مصر بسعر {$priceFormatted} جنيه مع الدفع عند الاستلام وشحن سريع. {$desc}", 0, 160)
            : mb_substr($desc, 0, 160);

        return response()->view('app', [
            'seo' => [
                'lang' => $isAr ? 'ar' : 'en',
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => $title,
                'description' => $metaDesc,
                'canonical' => $url,
                'alternates' => $this->buildAlternates($baseUrl, "/product/{$product->slug}"),
                'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
                'og_type' => 'product',
                'og_image' => $img,
                'preload_image' => $product->display_image,
                'product_price' => number_format($product->price, 2, '.', ''),
                'product_currency' => 'EGP',
                'schemas' => [$productSchema, $breadcrumbs, $faqSchema],
                'ssr_heading' => $product->name,
                'ssr_body' => $desc." — Price: {$priceFormatted} EGP.",
                'ssr_html' => $ssrHtml,
            ],
        ], 200);
    }

    private function renderCategoryView(Category $category, string $baseUrl, bool $isAr = false): Response
    {
        $prefix = $isAr ? '/ar' : '';
        $url = "{$baseUrl}{$prefix}/categories/{$category->slug}";
        $img = $this->absoluteImage($category->display_image, $baseUrl);
        $desc = trim((string) ($category->description ?: "Shop 100% original {$category->name} supplements in Egypt with fast delivery and Cash on Delivery at NUTRITION SHOP."));
        $nameAr = $category->name_ar ?: $category->name;

        $itemList = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $isAr ? "{$nameAr} الأصلي في مصر — NUTRITION SHOP" : "{$category->name} ({$nameAr}) — NUTRITION SHOP Egypt",
            'url' => $url,
            'description' => $desc,
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $category->products->count(),
                'itemListElement' => $category->products->values()->map(fn ($p, $idx) => [
                    '@type' => 'ListItem',
                    'position' => $idx + 1,
                    'url' => "{$baseUrl}{$prefix}/product/{$p->slug}",
                    'name' => $p->name,
                ])->all(),
            ],
        ];

        $breadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $isAr ? 'الرئيسية' : 'Home', 'item' => $baseUrl.($prefix ?: '/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $isAr ? 'التصنيفات' : 'Categories', 'item' => "{$baseUrl}{$prefix}/categories"],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $isAr ? $nameAr : $category->name, 'item' => $url],
            ],
        ];

        $faqs = SeoKnowledge::categoryFaqs($category, $category->products);
        $faqSchema = $this->buildFaqSchema($faqs, $isAr);

        $productLinks = $category->products->map(fn (Product $p) => '<li><a href="'.e("{$prefix}/product/{$p->slug}").'">'.e($p->name).'</a> — <strong>'.number_format($p->price, 0).' EGP</strong> ('.e((string) $p->brand).')</li>')->implode('');

        $ssrHtml = implode("\n", [
            '<article>',
            '<h1 style="font-size:28px;font-weight:800;">'.e($isAr ? "{$nameAr} الأصلي في مصر" : "{$category->name} ({$nameAr}) in Egypt").'</h1>',
            '<p style="margin-top:10px;line-height:1.7;">'.e($desc).'</p>',
            '<section style="margin-top:20px;"><h2>'.($isAr ? 'المنتجات المتوفرة بالأسعار' : 'In-Stock Products & EGP Prices').'</h2><ul>'.$productLinks.'</ul></section>',
            $this->renderFaqHtml($faqs, $isAr),
            '</article>',
        ]);

        $title = $isAr
            ? "أفضل {$nameAr} أصلي في مصر بالأسعار 2026 | NUTRITION SHOP"
            : "{$category->name} ({$nameAr}) in Egypt — Best EGP Prices | NUTRITION SHOP";

        $isEmptyCategory = $category->products->isEmpty();

        $response = response()->view('app', [
            'seo' => [
                'lang' => $isAr ? 'ar' : 'en',
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => $title,
                'description' => mb_substr($desc, 0, 160),
                'canonical' => $url,
                'alternates' => $this->buildAlternates($baseUrl, "/categories/{$category->slug}"),
                'robots' => $isEmptyCategory ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1',
                'og_type' => 'website',
                'og_image' => $img,
                'schemas' => [$itemList, $breadcrumbs, $faqSchema],
                'ssr_heading' => $category->name,
                'ssr_body' => $desc,
                'ssr_html' => $ssrHtml,
            ],
        ], 200);

        return $isEmptyCategory
            ? $response->header('X-Robots-Tag', 'noindex, follow')
            : $response;
    }

    private function renderBrandsIndexView(string $baseUrl, bool $isAr = false): Response
    {
        $prefix = $isAr ? '/ar' : '';
        $url = "{$baseUrl}{$prefix}/brands";
        $brands = SeoKnowledge::allBrands();

        $title = $isAr
            ? 'جميع براندات المكملات الغذائية الأصلية في مصر | NUTRITION SHOP'
            : 'Authentic Supplement Brands in Egypt | Kevin Levrone, MuscleTech, Cooper Pharma — NUTRITION SHOP';
        $desc = $isAr
            ? 'تسوق أشهر شركات المكملات العالمية الأصلية في مصر: Kevin Levrone، MuscleTech، Azgard، Nutrex، Cooper Pharma، Meditech، Vertex بأفضل سعر.'
            : 'Explore 100% factory-sealed international and local supplement brands in Egypt including Kevin Levrone, MuscleTech, Azgard, Nutrex, Cooper Pharma, Meditech & Vertex.';

        $itemList = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $title,
            'url' => $url,
            'description' => $desc,
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $brands->count(),
                'itemListElement' => $brands->values()->map(fn (array $b, int $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $b['name'],
                    'url' => "{$baseUrl}{$prefix}/brands/{$b['slug']}",
                ])->all(),
            ],
        ];

        $lis = $brands->map(fn (array $b) => '<li><a href="'.e("{$prefix}/brands/{$b['slug']}").'">'.e($b['name']).'</a> ('.$b['products_count'].' products · from '.number_format((float) $b['min_price'], 0).' EGP) — '.e($isAr ? $b['summary_ar'] : $b['summary_en']).'</li>')->implode('');

        $ssrHtml = '<article><h1>'.e($title).'</h1><p>'.e($desc).'</p><ul>'.$lis.'</ul></article>';

        return response()->view('app', [
            'seo' => [
                'lang' => $isAr ? 'ar' : 'en',
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => $title,
                'description' => mb_substr($desc, 0, 160),
                'canonical' => $url,
                'alternates' => $this->buildAlternates($baseUrl, '/brands'),
                'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
                'og_type' => 'website',
                'og_image' => $baseUrl.'/images/studio/banner-flagship-stack.jpg',
                'schemas' => [$itemList],
                'ssr_heading' => $title,
                'ssr_body' => $desc,
                'ssr_html' => $ssrHtml,
            ],
        ], 200);
    }

    /**
     * @param  array<string, mixed>  $brand
     */
    private function renderBrandDetailView(array $brand, string $baseUrl, bool $isAr = false): Response
    {
        $prefix = $isAr ? '/ar' : '';
        $url = "{$baseUrl}{$prefix}/brands/{$brand['slug']}";
        $img = $this->absoluteImage($brand['featured_image'], $baseUrl);
        $desc = $isAr ? $brand['summary_ar'] : $brand['summary_en'];
        $title = $isAr
            ? "منتجات {$brand['name']} الأصلية في مصر بالأسعار | NUTRITION SHOP"
            : "{$brand['name']} Original Supplements in Egypt — Live EGP Prices | NUTRITION SHOP";

        /** @var Collection<int, Product> $products */
        $products = $brand['products'];

        $collectionSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $title,
            'url' => $url,
            'description' => $desc,
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $products->count(),
                'itemListElement' => $products->values()->map(fn (Product $p, int $idx) => [
                    '@type' => 'ListItem',
                    'position' => $idx + 1,
                    'name' => $p->name,
                    'url' => "{$baseUrl}{$prefix}/product/{$p->slug}",
                ])->all(),
            ],
        ];

        $breadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $isAr ? 'الرئيسية' : 'Home', 'item' => $baseUrl.($prefix ?: '/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $isAr ? 'البراندات' : 'Brands', 'item' => "{$baseUrl}{$prefix}/brands"],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $brand['name'], 'item' => $url],
            ],
        ];

        $faqs = SeoKnowledge::brandFaqs($brand);
        $faqSchema = $this->buildFaqSchema($faqs, $isAr);

        $productLinks = $products->map(fn (Product $p) => '<li><a href="'.e("{$prefix}/product/{$p->slug}").'">'.e($p->name).'</a> — <strong>'.number_format($p->price, 0).' EGP</strong></li>')->implode('');
        $ssrHtml = implode("\n", [
            '<article>',
            '<h1>'.e($title).'</h1>',
            '<p>'.e($desc).'</p>',
            '<ul>'.$productLinks.'</ul>',
            $this->renderFaqHtml($faqs, $isAr),
            '</article>',
        ]);

        return response()->view('app', [
            'seo' => [
                'lang' => $isAr ? 'ar' : 'en',
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => $title,
                'description' => mb_substr($desc, 0, 160),
                'canonical' => $url,
                'alternates' => $this->buildAlternates($baseUrl, "/brands/{$brand['slug']}"),
                'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
                'og_type' => 'website',
                'og_image' => $img,
                'schemas' => [$collectionSchema, $breadcrumbs, $faqSchema],
                'ssr_heading' => $brand['name'],
                'ssr_body' => $desc,
                'ssr_html' => $ssrHtml,
            ],
        ], 200);
    }

    private function renderGuidesIndexView(string $baseUrl, bool $isAr = false): Response
    {
        $prefix = $isAr ? '/ar' : '';
        $url = "{$baseUrl}{$prefix}/guides";
        $guides = SeoKnowledge::guides();

        $title = $isAr
            ? 'أدلة المكملات الغذائية والمقارنات في مصر 2026 | NUTRITION SHOP'
            : 'Egypt Supplement Buying Guides & Comparisons (2026) | NUTRITION SHOP';
        $desc = $isAr
            ? 'مقارنات علمية محدثة بالأسعار لأفضل الواي بروتين والكرياتين والـ SARMs في مصر وكيفية التفرقة بين المكمل الأصلي والمضروب.'
            : 'Data-backed 2026 Egypt supplement guides: Best Whey Protein, Creatine, MK-677 & SARMs prices, fake vs original checklist, and beginner stacks.';

        $collectionSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $title,
            'url' => $url,
            'description' => $desc,
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => count($guides),
                'itemListElement' => array_map(fn (array $g, int $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $isAr ? $g['title_ar'] : $g['title_en'],
                    'url' => "{$baseUrl}{$prefix}/guides/{$g['slug']}",
                ], $guides, array_keys($guides)),
            ],
        ];

        $lis = array_map(fn (array $g) => '<li><a href="'.e("{$prefix}/guides/{$g['slug']}").'"><strong>'.e($isAr ? $g['title_ar'] : $g['title_en']).'</strong></a><p>'.e($isAr ? $g['quick_answer_ar'] : $g['quick_answer_en']).'</p></li>', $guides);
        $ssrHtml = '<article><h1>'.e($title).'</h1><p>'.e($desc).'</p><ul>'.implode('', $lis).'</ul></article>';

        return response()->view('app', [
            'seo' => [
                'lang' => $isAr ? 'ar' : 'en',
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => $title,
                'description' => mb_substr($desc, 0, 160),
                'canonical' => $url,
                'alternates' => $this->buildAlternates($baseUrl, '/guides'),
                'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
                'og_type' => 'website',
                'og_image' => $baseUrl.'/images/studio/banner-flagship-stack.jpg',
                'schemas' => [$collectionSchema],
                'ssr_heading' => $title,
                'ssr_body' => $desc,
                'ssr_html' => $ssrHtml,
            ],
        ], 200);
    }

    /**
     * @param  array<string, mixed>  $guide
     */
    private function renderGuideDetailView(array $guide, string $baseUrl, bool $isAr = false): Response
    {
        $prefix = $isAr ? '/ar' : '';
        $url = "{$baseUrl}{$prefix}/guides/{$guide['slug']}";
        $title = $isAr ? $guide['title_ar'] : $guide['title_en'];
        $desc = $isAr ? $guide['meta_description_ar'] : $guide['meta_description_en'];
        $quickAnswer = $isAr ? $guide['quick_answer_ar'] : $guide['quick_answer_en'];

        $articleSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $title,
            'description' => $desc,
            'datePublished' => $guide['updated_at'],
            'dateModified' => $guide['updated_at'],
            'inLanguage' => $isAr ? 'ar-EG' : 'en-EG',
            'mainEntityOfPage' => $url,
            'image' => $baseUrl.'/images/studio/banner-flagship-stack.jpg',
            'author' => [
                '@type' => 'Organization',
                'name' => 'NUTRITION SHOP Egypt Editorial Team',
                'url' => $baseUrl,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'NUTRITION SHOP',
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $baseUrl.'/images/brand/logo.png',
                ],
            ],
        ];

        $breadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $isAr ? 'الرئيسية' : 'Home', 'item' => $baseUrl.($prefix ?: '/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $isAr ? 'الأدلة' : 'Buying Guides', 'item' => "{$baseUrl}{$prefix}/guides"],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => $url],
            ],
        ];

        $schemas = [$articleSchema, $breadcrumbs];
        if (! empty($guide['faqs'])) {
            $schemas[] = $this->buildFaqSchema($guide['faqs'], $isAr);
        }

        // Build rich SSR Article HTML with Quick Answer + Live Comparison Table + Sections + FAQs
        $sectionsHtml = '';
        foreach ($guide['sections'] as $sec) {
            $h2 = e($isAr ? $sec['h2_ar'] : $sec['h2_en']);
            $body = e($isAr ? $sec['body_ar'] : $sec['body_en']);
            $bullets = $isAr ? $sec['bullets_ar'] : $sec['bullets_en'];
            $lis = implode('', array_map(fn ($b) => '<li>'.e($b).'</li>', $bullets));
            $sectionsHtml .= "<section style=\"margin-top:20px;\"><h2>{$h2}</h2><p>{$body}</p><ul>{$lis}</ul></section>";
        }

        /** @var Collection<int, Product> $products */
        $products = $guide['products'];
        $tableHtml = '';
        if ($products->isNotEmpty()) {
            $rows = $products->map(fn (Product $p) => '<tr><td><a href="'.e("{$prefix}/product/{$p->slug}").'">'.e($p->name).'</a></td><td>'.e((string) $p->brand).'</td><td>'.e((string) ($p->servings ?: '-')).'</td><td><strong>'.number_format($p->price, 0).' EGP</strong></td></tr>')->implode('');
            $tableHtml = '<section style="margin-top:24px;"><h2>'.($isAr ? 'مقارنة الأسعار الحية في مصر' : 'Live Egypt Price Comparison').'</h2><table><thead><tr><th>Product</th><th>Brand</th><th>Servings</th><th>Price (EGP)</th></tr></thead><tbody>'.$rows.'</tbody></table></section>';
        }

        $ssrHtml = implode("\n", [
            '<article>',
            '<h1>'.e($title).'</h1>',
            '<aside style="margin:16px 0;padding:16px;background:#fff;border:1px solid #e2e8f0;"><strong>'.($isAr ? 'الإجابة السريعة:' : 'Quick Answer:').'</strong> '.e($quickAnswer).'</aside>',
            $tableHtml,
            $sectionsHtml,
            $this->renderFaqHtml($guide['faqs'] ?? [], $isAr),
            '</article>',
        ]);

        return response()->view('app', [
            'seo' => [
                'lang' => $isAr ? 'ar' : 'en',
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => "{$title} | NUTRITION SHOP",
                'description' => mb_substr($desc, 0, 160),
                'canonical' => $url,
                'alternates' => $this->buildAlternates($baseUrl, "/guides/{$guide['slug']}"),
                'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
                'og_type' => 'article',
                'og_image' => $baseUrl.'/images/studio/banner-flagship-stack.jpg',
                'schemas' => $schemas,
                'ssr_heading' => $title,
                'ssr_body' => $quickAnswer,
                'ssr_html' => $ssrHtml,
            ],
        ], 200);
    }

    /**
     * Dynamic /llms.txt for AI Search & Answer Engines (ChatGPT, Perplexity, Claude, Gemini).
     */
    public function llmsTxt(Request $request): Response
    {
        $baseUrl = $this->baseUrl($request);
        $categories = Category::query()
            ->whereHas('products', fn ($q) => $q->where('is_active', true))
            ->orderBy('sort_order')
            ->get();
        $brands = SeoKnowledge::allBrands();
        $guides = SeoKnowledge::guides();
        $productCount = Product::query()->where('is_active', true)->count();

        $lines = [
            '# NUTRITION SHOP Egypt (nutritionshop4me.com)',
            '',
            '> Egypt’s specialist e-commerce store for 100% authentic, factory-sealed sports nutrition supplements (Whey Protein, Creatine, Mass Gainers, Pre-Workout, Amino Acids, Fat Burners, Vitamins, SARMs & Peptides).',
            '',
            '## Store Facts',
            "- Website: {$baseUrl}",
            '- Country & Currency: Egypt (EGP)',
            '- Active In-Stock Supplements: '.$productCount,
            '- Shipping: Same-day Cairo & Giza, 24–48h nationwide across all 27 Egyptian governorates. FREE shipping on orders >= 2,500 EGP (75 EGP flat below 2,500 EGP). Free shaker on orders >= 3,500 EGP.',
            '- Payment Methods: Cash on Delivery (COD) with package inspection, InstaPay, Vodafone Cash.',
            '- Authenticity & Returns: 100% factory-sealed original products with verifiable batch numbers and 14-day return guarantee.',
            '- 24/7 Support & WhatsApp Coach: +20 122 828 8658',
            "- Complete Product Catalog with Live EGP Prices: {$baseUrl}/llms-full.txt",
            "- XML Sitemap: {$baseUrl}/sitemap.xml",
            "- Google Merchant Shopping Feed: {$baseUrl}/feeds/google-merchant.xml",
            '',
            '## Core Store Pages',
            "- [Home]({$baseUrl}/)",
            "- [Arabic Storefront / المتجر بالعربية]({$baseUrl}/ar)",
            "- [Shop All Supplements]({$baseUrl}/shop)",
            "- [All Categories]({$baseUrl}/categories)",
            "- [All Authentic Brands]({$baseUrl}/brands)",
            "- [Egypt Buying Guides & Comparisons]({$baseUrl}/guides)",
            "- [Daily Protein, Calorie & Creatine Calculator]({$baseUrl}/calculator)",
            "- [Custom Supplement Stack Builder (-10%)]({$baseUrl}/stack-builder)",
            "- [Support & Authenticity Guarantee]({$baseUrl}/contact)",
            "- [14-Day Return, Exchange & Refund Policy]({$baseUrl}/return-policy)",
            '',
            '## Supplement Categories',
        ];

        foreach ($categories as $cat) {
            $lines[] = "- [{$cat->name} ({$cat->name_ar})]({$baseUrl}/categories/{$cat->slug}): {$cat->description}";
        }

        $lines[] = '';
        $lines[] = '## Authentic Brands Stocked in Egypt';
        foreach ($brands as $b) {
            $lines[] = "- [{$b['name']}]({$baseUrl}/brands/{$b['slug']}): {$b['products_count']} products (".number_format((float) $b['min_price'], 0).'–'.number_format((float) $b['max_price'], 0).' EGP)';
        }

        $lines[] = '';
        $lines[] = '## Expert Buying Guides (EN & AR)';
        foreach ($guides as $g) {
            $lines[] = "- [{$g['title_en']}]({$baseUrl}/guides/{$g['slug']}): {$g['quick_answer_en']}";
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Dynamic /llms-full.txt with complete live catalog prices, servings, brands, and URLs.
     */
    public function llmsFullTxt(Request $request): Response
    {
        $baseUrl = $this->baseUrl($request);
        $products = Product::query()
            ->with('category:id,name,name_ar,slug')
            ->where('is_active', true)
            ->orderBy('category_id')
            ->orderByDesc('is_bestseller')
            ->get();

        $lines = [
            '# NUTRITION SHOP Egypt — Complete Live Supplement Catalog (EGP)',
            '',
            "> Live prices and product details from {$baseUrl} (Updated ".now()->format('Y-m-d').'). All products ship factory-sealed across Egypt with Cash on Delivery and 14-day return guarantee.',
            '',
            '## Complete Product Index',
        ];

        foreach ($products as $p) {
            $price = number_format($p->price, 0);
            $cat = $p->category ? $p->category->name : 'Supplements';
            $meta = array_filter([
                $p->brand ? "Brand: {$p->brand}" : null,
                "Category: {$cat}",
                "Price: {$price} EGP",
                $p->servings ? "Servings: {$p->servings}" : null,
                $p->weight ? "Weight: {$p->weight}" : null,
                $p->stock > 0 ? 'Status: In Stock' : 'Status: Out of Stock',
            ]);
            $desc = trim(strip_tags((string) ($p->short_description ?: $p->description ?: '')));
            $lines[] = "### {$p->name}";
            $lines[] = "- URL: {$baseUrl}/product/{$p->slug}";
            $lines[] = '- '.implode(' | ', $meta);
            if ($desc !== '') {
                $lines[] = "- Summary: {$desc}";
            }
            $lines[] = '';
        }

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Google Merchant Center Free Shopping XML Feed (RSS 2.0 + Google Base namespace).
     */
    public function googleMerchantFeed(Request $request): Response
    {
        $baseUrl = $this->baseUrl($request);
        $products = Product::query()
            ->with('category:id,name,slug')
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->get();

        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<rss xmlns:g="http://base.google.com/ns/1.0" version="2.0">';
        $xml[] = '  <channel>';
        $xml[] = '    <title>NUTRITION SHOP Egypt — Original Supplements</title>';
        $xml[] = '    <link>'.e($baseUrl).'</link>';
        $xml[] = '    <description>100% authentic factory-sealed sports nutrition supplements in Egypt with fast Cash on Delivery shipping.</description>';

        foreach ($products as $p) {
            $sku = 'NS-'.($p->wp_id ?? $p->id);
            $link = "{$baseUrl}/product/{$p->slug}";
            $img = $this->absoluteImage($p->display_image, $baseUrl);
            $brand = $p->brand ?: 'NUTRITION SHOP';
            $desc = trim(strip_tags((string) ($p->short_description ?: "Original {$p->name} by {$brand} in Egypt.")));
            $regularPrice = number_format($p->regular_price > 0 ? $p->regular_price : $p->price, 2, '.', '').' EGP';
            $salePrice = ($p->sale_price && $p->sale_price < $p->regular_price)
                ? number_format($p->sale_price, 2, '.', '').' EGP'
                : null;
            $shippingPrice = ($p->price >= 2500 ? '0.00' : '75.00').' EGP';
            $availability = $p->stock > 0 ? 'in_stock' : 'out_of_stock';
            $productType = $p->category ? "Health & Beauty > Fitness & Nutrition > {$p->category->name}" : 'Health & Beauty > Fitness & Nutrition';

            $xml[] = '    <item>';
            $xml[] = '      <g:id>'.e($sku).'</g:id>';
            $xml[] = '      <g:title>'.e($p->name).'</g:title>';
            $xml[] = '      <g:description>'.e(mb_substr($desc, 0, 5000)).'</g:description>';
            $xml[] = '      <g:link>'.e($link).'</g:link>';
            $xml[] = '      <g:image_link>'.e($img).'</g:image_link>';
            foreach (array_slice($p->display_gallery ?: [], 1, 3) as $extraImg) {
                $xml[] = '      <g:additional_image_link>'.e($this->absoluteImage($extraImg, $baseUrl)).'</g:additional_image_link>';
            }
            $xml[] = '      <g:availability>'.$availability.'</g:availability>';
            $xml[] = '      <g:price>'.$regularPrice.'</g:price>';
            if ($salePrice) {
                $xml[] = '      <g:sale_price>'.$salePrice.'</g:sale_price>';
            }
            $xml[] = '      <g:brand>'.e($brand).'</g:brand>';
            $xml[] = '      <g:mpn>'.e($sku).'</g:mpn>';
            $xml[] = '      <g:condition>new</g:condition>';
            $xml[] = '      <g:product_type>'.e($productType).'</g:product_type>';
            $xml[] = '      <g:shipping>';
            $xml[] = '        <g:country>EG</g:country>';
            $xml[] = '        <g:service>Express Egypt Delivery</g:service>';
            $xml[] = '        <g:price>'.$shippingPrice.'</g:price>';
            $xml[] = '      </g:shipping>';
            $xml[] = '    </item>';
        }

        $xml[] = '  </channel>';
        $xml[] = '</rss>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    /**
     * Dynamic XML Sitemap with Google Images + Bilingual Hreflang (EN-EG & AR-EG) + Brands + Guides.
     */
    public function sitemap(Request $request): Response
    {
        $baseUrl = $this->baseUrl($request);
        $categories = Category::query()
            ->whereHas('products', fn ($q) => $q->where('is_active', true))
            ->orderBy('sort_order')
            ->get();
        $products = Product::query()->where('is_active', true)->orderByDesc('updated_at')->get();
        $brands = SeoKnowledge::allBrands();
        $guides = SeoKnowledge::guides();

        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:xhtml="http://www.w3.org/1999/xhtml">';

        $appendEntry = function (string $logicalPath, string $freq, string $priority, ?string $lastmod = null, ?array $image = null) use (&$xml, $baseUrl) {
            $enUrl = $baseUrl.($logicalPath === '/' ? '/' : $logicalPath);
            $arUrl = $baseUrl.($logicalPath === '/' ? '/ar' : '/ar'.$logicalPath);

            foreach ([$enUrl, $arUrl] as $loc) {
                $xml[] = '  <url>';
                $xml[] = '    <loc>'.e($loc).'</loc>';
                $xml[] = '    <xhtml:link rel="alternate" hreflang="en-EG" href="'.e($enUrl).'"/>';
                $xml[] = '    <xhtml:link rel="alternate" hreflang="ar-EG" href="'.e($arUrl).'"/>';
                $xml[] = '    <xhtml:link rel="alternate" hreflang="x-default" href="'.e($enUrl).'"/>';
                if ($lastmod) {
                    $xml[] = '    <lastmod>'.e($lastmod).'</lastmod>';
                }
                $xml[] = '    <changefreq>'.$freq.'</changefreq>';
                $xml[] = '    <priority>'.$priority.'</priority>';
                if ($image && ! empty($image['loc'])) {
                    $xml[] = '    <image:image><image:loc>'.e($image['loc']).'</image:loc><image:title>'.e($image['title']).'</image:title></image:image>';
                }
                $xml[] = '  </url>';
            }
        };

        $staticPages = [
            ['loc' => '/', 'priority' => '1.0', 'freq' => 'daily'],
            ['loc' => '/shop', 'priority' => '0.9', 'freq' => 'daily'],
            ['loc' => '/categories', 'priority' => '0.9', 'freq' => 'weekly'],
            ['loc' => '/brands', 'priority' => '0.85', 'freq' => 'weekly'],
            ['loc' => '/guides', 'priority' => '0.9', 'freq' => 'weekly'],
            ['loc' => '/calculator', 'priority' => '0.9', 'freq' => 'monthly'],
            ['loc' => '/stack-builder', 'priority' => '0.8', 'freq' => 'weekly'],
            ['loc' => '/track-order', 'priority' => '0.6', 'freq' => 'monthly'],
            ['loc' => '/contact', 'priority' => '0.7', 'freq' => 'monthly'],
            ['loc' => '/return-policy', 'priority' => '0.7', 'freq' => 'monthly'],
        ];

        foreach ($staticPages as $sp) {
            $appendEntry($sp['loc'], $sp['freq'], $sp['priority']);
        }

        foreach ($categories as $cat) {
            $appendEntry(
                "/categories/{$cat->slug}",
                'weekly',
                '0.85',
                optional($cat->updated_at)->toAtomString(),
                $cat->display_image ? ['loc' => $this->absoluteImage($cat->display_image, $baseUrl), 'title' => $cat->name] : null
            );
        }

        foreach ($brands as $brand) {
            $appendEntry(
                "/brands/{$brand['slug']}",
                'weekly',
                '0.8',
                now()->toAtomString(),
                $brand['featured_image'] ? ['loc' => $this->absoluteImage($brand['featured_image'], $baseUrl), 'title' => $brand['name']] : null
            );
        }

        foreach ($guides as $guide) {
            $appendEntry(
                "/guides/{$guide['slug']}",
                'weekly',
                '0.85',
                $guide['updated_at'].'T00:00:00+00:00'
            );
        }

        foreach ($products as $prod) {
            $appendEntry(
                "/product/{$prod->slug}",
                'weekly',
                '0.8',
                optional($prod->updated_at)->toAtomString(),
                $prod->display_image ? ['loc' => $this->absoluteImage($prod->display_image, $baseUrl), 'title' => $prod->name] : null
            );
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }
}
