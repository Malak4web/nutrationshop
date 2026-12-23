<!DOCTYPE html>
<html lang="{{ $seo['lang'] ?? 'en' }}" dir="{{ $seo['dir'] ?? 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="google-site-verification" content="oipyOOT23iouFv0rjl6QiECd3IFCJZevGoqHu1ekqs0" />
    <meta name="theme-color" content="#0D0F13">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="/manifest.json">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo['title'] ?? 'NUTRITION SHOP — Strength Starts Here | Original Supplements Egypt' }}</title>
    <meta name="description" content="{{ $seo['description'] ?? '100% authentic factory-sealed supplements delivered fast across Egypt.' }}">
    <meta name="robots" content="{{ $seo['robots'] ?? 'index, follow' }}">
    <link rel="canonical" href="{{ $seo['canonical'] ?? url()->current() }}">
    @foreach($seo['alternates'] ?? [] as $alt)
    <link rel="alternate" hreflang="{{ $alt['hreflang'] }}" href="{{ $alt['href'] }}">
    @endforeach
    <link rel="alternate" type="text/plain" title="LLMs.txt" href="{{ url('/llms.txt') }}">
    <link rel="icon" type="image/png" href="/images/brand/logo.png">
    @if(!empty($isHomeRoute))
    <link rel="preload" as="image" fetchpriority="high" href="/images/studio/banner-editorial-lab.jpg" media="(min-width: 768px)">
    <link rel="preload" as="image" fetchpriority="high" href="/images/studio/banner-flagship-stack.jpg" media="(max-width: 767px)">
    @elseif(!empty($seo['preload_image']))
    <link rel="preload" as="image" fetchpriority="high" href="{{ $seo['preload_image'] }}">
    @endif

    <!-- Open Graph / WhatsApp / Facebook Rich Preview -->
    <meta property="og:site_name" content="NUTRITION SHOP">
    <meta property="og:type" content="{{ $seo['og_type'] ?? 'website' }}">
    <meta property="og:title" content="{{ $seo['title'] ?? 'NUTRITION SHOP — Strength Starts Here' }}">
    <meta property="og:description" content="{{ $seo['description'] ?? '' }}">
    <meta property="og:url" content="{{ $seo['canonical'] ?? url()->current() }}">
    <meta property="og:image" content="{{ $seo['og_image'] ?? url('/images/brand/logo.png') }}">
    <meta property="og:locale" content="{{ ($seo['lang'] ?? 'en') === 'ar' ? 'ar_EG' : 'en_US' }}">
    <meta property="og:locale:alternate" content="{{ ($seo['lang'] ?? 'en') === 'ar' ? 'en_US' : 'ar_EG' }}">
    @if(!empty($seo['product_price']))
    <meta property="product:price:amount" content="{{ $seo['product_price'] }}">
    <meta property="product:price:currency" content="{{ $seo['product_currency'] ?? 'EGP' }}">
    @endif

    <!-- Twitter / X Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo['title'] ?? 'NUTRITION SHOP' }}">
    <meta name="twitter:description" content="{{ $seo['description'] ?? '' }}">
    <meta name="twitter:image" content="{{ $seo['og_image'] ?? url('/images/brand/logo.png') }}">

    <!-- Google Rich Snippets & AEO/GEO JSON-LD Structured Data -->
    @foreach($seo['schemas'] ?? [] as $schema)
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endforeach

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Cairo:wght@500;600;700;800&family=Lexend+Deca:wght@400;500;600;700&display=optional" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Cairo:wght@500;600;700;800&family=Lexend+Deca:wght@400;500;600;700&display=optional" rel="stylesheet"></noscript>
    @if(!empty($ga4Id))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @json($ga4Id));
    </script>
    @endif
    @if(!empty($gtmId))
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@json($gtmId));</script>
    @endif
    <script>document.documentElement.classList.add('js-booting');</script>
    <style>
        #app-preloader { display: none; }
        .js-booting #ssr-fallback { display: none !important; }
        .js-booting #app-preloader {
            display: flex !important;
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: #0D0F13;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 16px;
        }
        @keyframes ns-spin { to { transform: rotate(360deg); } }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F6F7F9] text-[#181A20] antialiased">
    {{-- Full Semantic Server-Side Rendered Content inside #app so Googlebot, ChatGPT, Perplexity & Claude read 100% of page facts without JS; JS users see instant branded preloader with zero text flash --}}
    <div id="app">
        <div id="app-preloader" aria-hidden="true">
            <img src="/images/brand/logo.png" alt="Nutrition Shop" style="height:56px;width:auto;object-fit:contain;background:#fff;padding:6px;border-radius:14px;">
            <div style="width:28px;height:28px;border:3px solid rgba(254,131,28,0.22);border-top-color:#FE831C;border-radius:999px;animation:ns-spin 0.7s linear infinite;"></div>
        </div>
        <main id="ssr-fallback" style="max-width: 1120px; margin: 0 auto; padding: 32px 20px; font-family: 'Lexend Deca', 'Cairo', sans-serif; color: #181A20;">
            @php($isArBlade = ($seo['lang'] ?? 'en') === 'ar')
            <header style="margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid #e2e8f0;">
                <a href="{{ $isArBlade ? '/ar' : '/' }}" style="font-weight: 800; font-size: 20px; color: #0D0F13; text-decoration: none;">{{ $isArBlade ? 'نيوترشن شوب مصر (NUTRITION SHOP)' : 'NUTRITION SHOP Egypt' }}</a>
                <nav aria-label="Main Navigation" style="margin-top: 10px; display: flex; flex-wrap: wrap; gap: 14px; font-size: 13px;">
                    @if($isArBlade)
                        <a href="/ar">الرئيسية</a>
                        <a href="/ar/shop">كل المكملات</a>
                        <a href="/ar/categories">التصنيفات</a>
                        <a href="/ar/brands">البراندات الأصلية</a>
                        <a href="/ar/guides">أدلة الشراء</a>
                        <a href="/ar/calculator">حاسبة البروتين</a>
                        <a href="/ar/stack-builder">صمّم كورسك (-10%)</a>
                        <a href="/ar/return-policy">سياسة الاسترجاع</a>
                        <a href="/ar/contact">الدعم والضمان</a>
                        <a href="/">English</a>
                    @else
                        <a href="/">Home</a>
                        <a href="/shop">Shop All Supplements</a>
                        <a href="/categories">Categories</a>
                        <a href="/brands">Brands</a>
                        <a href="/guides">Buying Guides</a>
                        <a href="/calculator">Protein Calculator</a>
                        <a href="/stack-builder">Stack Builder (-10%)</a>
                        <a href="/contact">Support &amp; Guarantee</a>
                        <a href="/return-policy">Return &amp; Refund Policy</a>
                        <a href="/ar">العربية</a>
                    @endif
                </nav>
            </header>
            @if(!empty($seo['ssr_html']))
                {!! $seo['ssr_html'] !!}
            @else
                <article>
                    <h1 style="font-size: 28px; font-weight: 800;">{{ $seo['ssr_heading'] ?? 'NUTRITION SHOP — Strength Starts Here' }}</h1>
                    <p style="margin-top: 12px; line-height: 1.7;">{{ $seo['ssr_body'] ?? '' }}</p>
                </article>
            @endif
            <footer style="margin-top: 32px; padding-top: 16px; border-top: 1px solid #e2e8f0; font-size: 13px; display: flex; flex-wrap: wrap; gap: 14px;">
                <a href="/return-policy">Return &amp; Refund Policy</a>
                <a href="/ar/return-policy">سياسة الاسترجاع والاستبدال</a>
                <a href="/contact">Contact &amp; Shipping</a>
                <a href="/shop">Shop All Supplements</a>
                <span>© {{ date('Y') }} NUTRITION SHOP Egypt (+20 122 828 8658)</span>
            </footer>
        </main>
    </div>
    @if(!empty($bootstrapPayload))
    <script id="ns-bootstrap-data" type="application/json">{!! json_encode($bootstrapPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
</body>
</html>
