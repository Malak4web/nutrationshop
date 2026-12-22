<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="google-site-verification" content="oipyOOT23iouFv0rjl6QiECd3IFCJZevGoqHu1ekqs0" />
    <meta name="theme-color" content="#0D0F13">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="/manifest.json">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo['title'] ?? 'NUTRITION SHOP — Strength Starts Here | Original Supplements Egypt' }}</title>
    <meta name="description" content="{{ $seo['description'] ?? '100% authentic factory-sealed supplements delivered fast across Egypt.' }}">
    <meta name="robots" content="{{ $seo['robots'] ?? 'index, follow' }}">
    <link rel="canonical" href="{{ $seo['canonical'] ?? url()->current() }}">
    <link rel="icon" type="image/png" href="/images/brand/logo.png">

    <!-- Open Graph / WhatsApp / Facebook Rich Preview -->
    <meta property="og:site_name" content="NUTRITION SHOP">
    <meta property="og:type" content="{{ $seo['og_type'] ?? 'website' }}">
    <meta property="og:title" content="{{ $seo['title'] ?? 'NUTRITION SHOP — Strength Starts Here' }}">
    <meta property="og:description" content="{{ $seo['description'] ?? '' }}">
    <meta property="og:url" content="{{ $seo['canonical'] ?? url()->current() }}">
    <meta property="og:image" content="{{ $seo['og_image'] ?? url('/images/brand/logo.png') }}">
    <meta property="og:locale" content="en_US">
    <meta property="og:locale:alternate" content="ar_EG">
    @if(!empty($seo['product_price']))
    <meta property="product:price:amount" content="{{ $seo['product_price'] }}">
    <meta property="product:price:currency" content="{{ $seo['product_currency'] ?? 'EGP' }}">
    @endif

    <!-- Twitter / X Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo['title'] ?? 'NUTRITION SHOP' }}">
    <meta name="twitter:description" content="{{ $seo['description'] ?? '' }}">
    <meta name="twitter:image" content="{{ $seo['og_image'] ?? url('/images/brand/logo.png') }}">

    <!-- Google Rich Snippets JSON-LD Structured Data -->
    @foreach($seo['schemas'] ?? [] as $schema)
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endforeach

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Cairo:wght@500;600;700;800&family=Lexend+Deca:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F6F7F9] text-[#181A20] antialiased">
    <div id="app">
        {{-- Semantic Server-Rendered Fallback for Search Crawlers before JS Hydration --}}
        <noscript>
            <main style="max-width: 960px; margin: 40px auto; padding: 24px; font-family: sans-serif;">
                <h1>{{ $seo['ssr_heading'] ?? 'NUTRITION SHOP — Strength Starts Here' }}</h1>
                <p>{{ $seo['ssr_body'] ?? '' }}</p>
                <nav>
                    <a href="/">Home</a> |
                    <a href="/shop">Shop All Supplements</a> |
                    <a href="/categories">Categories</a> |
                    <a href="/stack-builder">Stack Builder</a> |
                    <a href="/contact">Support & Guarantee</a>
                </nav>
            </main>
        </noscript>
    </div>
</body>
</html>
