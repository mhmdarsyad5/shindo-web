@php
    $routeName = \Illuminate\Support\Facades\Route::currentRouteName();
    $isDetailRoute = in_array($routeName, ['produk.detail', 'produk.series', 'blog.detail'], true);

    $yieldTitle = trim((string) \Illuminate\Support\Facades\View::yieldContent('title'));
    $yieldDescription = trim((string) \Illuminate\Support\Facades\View::yieldContent('meta_description'));
    $yieldKeywords = trim((string) \Illuminate\Support\Facades\View::yieldContent('meta_keywords'));
    $yieldOgImage = trim((string) \Illuminate\Support\Facades\View::yieldContent('og_image'));

    $defaultTitle = $site->site_name ?? 'SHINDO | Dealer Resmi SHACMAN Indonesia';
    $defaultDescription = $settings->meta_description ?? 'Authorized Dealer Resmi SHACMAN Indonesia - Solusi Truk Heavy Duty Terbaik & Tangguh di Segala Medan.';

    if ($isDetailRoute) {
        $finalTitle = $yieldTitle ?: ($pageSeo?->meta_title ?: $defaultTitle);
        $finalDescription = $yieldDescription ?: ($pageSeo?->meta_description ?: $defaultDescription);
        $finalKeywords = $yieldKeywords ?: ($pageSeo?->meta_keywords ?: '');
    } else {
        $finalTitle = $pageSeo?->meta_title ?: ($yieldTitle ?: $defaultTitle);
        $finalDescription = $pageSeo?->meta_description ?: ($yieldDescription ?: $defaultDescription);
        $finalKeywords = $pageSeo?->meta_keywords ?: $yieldKeywords;
    }

    $finalOgImage = $yieldOgImage
        ?: ($pageSeo?->og_image_url ?: ($site?->navbar_logo_url ?: asset('images/shacman-shindo-white.png')));

    if (! empty($finalOgImage) && ! str_starts_with($finalOgImage, 'http')) {
        $finalOgImage = url($finalOgImage);
    }

    // Smart Canonical URL: force HTTPS when APP_URL uses https:// and keep only meaningful query params
    $canonicalBase = url()->current();
    if (str_starts_with((string) config('app.url'), 'https://')) {
        $canonicalBase = preg_replace('/^http:\/\//i', 'https://', $canonicalBase);
        $finalOgImage = preg_replace('/^http:\/\//i', 'https://', $finalOgImage);
    }

    $canonicalQuery = [];
    if ($routeName === 'produk' && filled(request('seri')) && strtolower((string) request('seri')) !== 'all') {
        $canonicalQuery['seri'] = strtolower((string) request('seri'));
    }
    if ($routeName === 'blog' && filled(request('kategori'))) {
        $canonicalQuery['kategori'] = (string) request('kategori');
    }
    if (in_array($routeName, ['produk', 'blog'], true) && request()->integer('page', 1) > 1) {
        $canonicalQuery['page'] = request()->integer('page', 1);
    }
    $canonicalUrl = ! empty($canonicalQuery)
        ? $canonicalBase.'?'.http_build_query($canonicalQuery)
        : $canonicalBase;

    // Staging IP protection: prevent indexing raw IP addresses before domain/SSL cutover
    $isRawIpHost = filter_var(request()->getHost(), FILTER_VALIDATE_IP) !== false;
    $robotsContent = $isRawIpHost
        ? 'noindex, nofollow'
        : ($routeName === 'blog.tag' ? 'noindex, follow' : 'index, follow');

    $ogType = match ($routeName) {
        'blog.detail' => 'article',
        'produk.detail' => 'product',
        default => 'website',
    };

    $faviconPath = parse_url(asset('favicon.png'), PHP_URL_PATH) ?: '/favicon.png';
    $appleTouchPath = parse_url(asset('apple-touch-icon.png'), PHP_URL_PATH) ?: '/apple-touch-icon.png';

    $siteRootUrl = rtrim((string) config('app.url', url('/')), '/');
@endphp

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $finalTitle }}</title>
<meta name="description" content="{{ $finalDescription }}">
@if(!empty($finalKeywords))
    <meta name="keywords" content="{{ $finalKeywords }}">
@endif
<meta name="robots" content="{{ $robotsContent }}">
<link rel="canonical" href="{{ $canonicalUrl }}">
@if(!empty($site->gsc_verification_code))
    <meta name="google-site-verification" content="{{ $site->gsc_verification_code }}">
@endif

@if(!empty($site->gtm_id))
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer',{{ Js::from($site->gtm_id) }});</script>
    <!-- End Google Tag Manager -->
@endif

@if(!empty($site->ga4_measurement_id))
    <!-- Google Analytics 4 -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($site->ga4_measurement_id) }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', {{ Js::from($site->ga4_measurement_id) }});
    </script>
@endif

<!-- Favicon -->
<link rel="icon" type="image/png" href="{{ $faviconPath }}">
<link rel="apple-touch-icon" href="{{ $appleTouchPath }}">

<!-- Open Graph -->
<meta property="og:locale" content="id_ID">
<meta property="og:type" content="{{ $ogType }}">
<meta property="og:site_name" content="{{ $site->site_name ?? 'PT Shindo Tractors Adiperkasa' }}">
<meta property="og:title" content="{{ $finalTitle }}">
<meta property="og:description" content="{{ $finalDescription }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
@if(!empty($finalOgImage))
    <meta property="og:image" content="{{ $finalOgImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
@endif

<!-- Twitter / X Card -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $finalTitle }}">
<meta name="twitter:description" content="{{ $finalDescription }}">
@if(!empty($finalOgImage))
    <meta name="twitter:image" content="{{ $finalOgImage }}">
@endif

{{-- Structured Data (JSON-LD Schema.org) --}}
@if($routeName === 'home')
    @php
        $sameAs = array_values(array_filter([
            $site->facebook_url ?? null,
            $site->instagram_url ?? null,
            $site->linkedin_url ?? null,
            $site->youtube_url ?? null,
        ]));
        $websiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $site->site_name ?? 'SHINDO | Dealer Resmi SHACMAN Indonesia',
            'alternateName' => 'PT Shindo Tractors Adiperkasa',
            'url' => $siteRootUrl,
        ];
        $orgSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'PT Shindo Tractors Adiperkasa',
            'url' => $siteRootUrl,
            'logo' => $site?->navbar_logo_url ?: asset('images/shacman-shindo-white.png'),
            'telephone' => $site->office_phone ?? '0821-2888-9556',
            'email' => $site->office_email ?? 'sales@shindo.id',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $site->office_address ?? 'Town House Cordoba No. 59, Kamal Muara, Penjaringan',
                'addressLocality' => 'Jakarta Utara',
                'addressRegion' => 'DKI Jakarta',
                'postalCode' => '14470',
                'addressCountry' => 'ID',
            ],
            'areaServed' => 'ID',
            'sameAs' => $sameAs,
            'subOrganization' => [
                ['@type' => 'AutoDealer', 'name' => 'PT Shindo Tractors Adiperkasa - Cabang Balikpapan', 'areaServed' => 'Balikpapan, Kalimantan Timur'],
                ['@type' => 'AutoDealer', 'name' => 'PT Shindo Tractors Adiperkasa - Cabang Morowali', 'areaServed' => 'Morowali, Sulawesi Tengah'],
                ['@type' => 'AutoDealer', 'name' => 'PT Shindo Tractors Adiperkasa - Cabang Semarang', 'areaServed' => 'Semarang, Jawa Tengah'],
                ['@type' => 'AutoDealer', 'name' => 'PT Shindo Tractors Adiperkasa - Cabang Surabaya', 'areaServed' => 'Surabaya, Jawa Timur'],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@elseif($routeName === 'blog.detail' && isset($post))
    @php
        $blogSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $finalDescription,
            'image' => $post->image_url,
            'author' => ['@type' => 'Organization', 'name' => 'PT Shindo Tractors Adiperkasa'],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'PT Shindo Tractors Adiperkasa',
                'logo' => ['@type' => 'ImageObject', 'url' => $site?->navbar_logo_url ?: asset('images/shacman-shindo-white.png')],
            ],
            'datePublished' => ($post->published_at ?? $post->created_at)?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'mainEntityOfPage' => $canonicalUrl,
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($blogSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@elseif($routeName === 'produk.detail' && isset($product))
    @php
        $productSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $finalDescription,
            'image' => $product->image_url,
            'brand' => ['@type' => 'Brand', 'name' => 'SHACMAN'],
            'category' => $product->type ?: 'Heavy Duty Dump Truck',
            'offers' => [
                '@type' => 'Offer',
                'availability' => 'https://schema.org/InStock',
                'priceCurrency' => 'IDR',
                'url' => $canonicalUrl,
                'seller' => ['@type' => 'Organization', 'name' => 'PT Shindo Tractors Adiperkasa'],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif

@php
    $breadcrumbItems = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
    ];
    if ($routeName === 'produk') {
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Produk', 'item' => route('produk')];
    } elseif ($routeName === 'produk.series' && isset($seriesKeyLower)) {
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Produk', 'item' => route('produk')];
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 3, 'name' => strtoupper($seriesKeyLower), 'item' => $canonicalUrl];
    } elseif ($routeName === 'produk.detail' && isset($product)) {
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Produk', 'item' => route('produk')];
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $product->name, 'item' => $canonicalUrl];
    } elseif ($routeName === 'layanan') {
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Layanan', 'item' => route('layanan')];
    } elseif ($routeName === 'spareparts') {
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Spareparts', 'item' => route('spareparts')];
    } elseif ($routeName === 'tentang-kami') {
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tentang Kami', 'item' => route('tentang-kami')];
    } elseif ($routeName === 'blog') {
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog & Artikel', 'item' => route('blog')];
    } elseif ($routeName === 'blog.detail' && isset($post)) {
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog & Artikel', 'item' => route('blog')];
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $post->title, 'item' => $canonicalUrl];
    } elseif ($routeName === 'kontak') {
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Kontak', 'item' => route('kontak')];
    }
@endphp
@if(count($breadcrumbItems) > 1)
    @php
        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $breadcrumbItems,
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
