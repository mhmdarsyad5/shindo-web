<?php

use App\Http\Controllers\LeadController;
use App\Models\AboutSetting;
use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\ContactSetting;
use App\Models\HomepageSetting;
use App\Models\Post;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceSetting;
use App\Models\SiteSetting;
use App\Models\SparepartsSetting;
use App\Models\TruckSeries;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Volt\Volt;

Route::get('/', function () {
    $settings = HomepageSetting::current();
    $serviceSetting = ServiceSetting::current();
    $site = SiteSetting::current();
    $truckSeries = TruckSeries::where('is_active', true)->orderBy('order_column')->get();
    $products = Product::where('is_active', true)->where('is_featured', true)->orderBy('order_column')->get();
    $services = Service::where('is_active', true)->orderBy('order_column')->get();
    $posts = Post::where('is_published', true)->orderBy('published_at', 'desc')->limit(3)->get();

    return view('welcome', compact('settings', 'serviceSetting', 'site', 'truckSeries', 'products', 'services', 'posts'));
})->name('home');

Route::get('/produk', function () {
    $activeSeri = strtolower((string) request('seri', 'all')) ?: 'all';
    $activeTipe = trim((string) request('tipe', ''));
    $searchQuery = trim((string) request('q', ''));

    $allActiveProducts = Product::where('is_active', true)->get(['id', 'truck_series_id', 'type']);
    $totalProductsCount = $allActiveProducts->count();
    $seriesCounts = $allActiveProducts->groupBy('truck_series_id')->map->count();
    $seriesIdsWithProducts = $allActiveProducts->pluck('truck_series_id')->filter()->unique();
    $productTypes = $allActiveProducts->pluck('type')->filter()->unique()->values();

    $truckSeries = TruckSeries::where('is_active', true)
        ->whereIn('id', $seriesIdsWithProducts)
        ->orderBy('order_column')
        ->get();

    $selectedSeries = ($activeSeri !== '' && $activeSeri !== 'all')
        ? $truckSeries->first(fn ($s): bool => strtolower((string) $s->name) === $activeSeri || strtolower((string) ($s->key ?? '')) === $activeSeri)
        : null;

    $products = Product::with('truckSeries')
        ->where('is_active', true)
        ->when($activeSeri !== '' && $activeSeri !== 'all', fn ($q) => $q->where('truck_series_id', $selectedSeries?->id ?? 0))
        ->when($activeTipe !== '', fn ($q) => $q->where('type', $activeTipe))
        ->when($searchQuery !== '', function ($q) use ($searchQuery): void {
            $like = '%'.$searchQuery.'%';
            $q->where(function ($sub) use ($like): void {
                $sub->where('name', 'like', $like)
                    ->orWhere('type', 'like', $like)
                    ->orWhere('drive', 'like', $like)
                    ->orWhere('engine', 'like', $like)
                    ->orWhere('capacity', 'like', $like);
            });
        })
        ->orderBy('order_column')
        ->paginate(9)
        ->withQueryString();

    $site = SiteSetting::current();

    return view('pages.produk', compact('truckSeries', 'products', 'site', 'totalProductsCount', 'seriesCounts', 'activeSeri', 'productTypes', 'activeTipe', 'searchQuery'));
})->name('produk');

Route::get('/produk/unit/{slug}', function (string $slug) {
    $product = Product::with('truckSeries')
        ->where('slug', $slug)
        ->where('is_active', true)
        ->firstOrFail();

    $seriesKey = strtolower($product->truckSeries?->key ?? $product->truckSeries?->name ?? '');
    if (empty($seriesKey) || ! in_array($seriesKey, ['h3000s', 'x5000', 'x3000', 'h3000', 'f3000'])) {
        $nameLower = strtolower($product->name);
        if (str_contains($nameLower, 'h3000s')) {
            $seriesKey = 'h3000s';
        } elseif (str_contains($nameLower, 'x5000')) {
            $seriesKey = 'x5000';
        } elseif (str_contains($nameLower, 'h3000')) {
            $seriesKey = 'h3000';
        } elseif (str_contains($nameLower, 'f3000')) {
            $seriesKey = 'f3000';
        } else {
            $seriesKey = 'x3000';
        }
    }

    $seriesDataKey = match ($seriesKey) {
        'h3000s' => 'h3000',
        'x5000' => 'x3000',
        default => $seriesKey,
    };

    $seriesData = config("series_data.{$seriesDataKey}", []);
    $productSpecs = config("product_specs.{$seriesKey}") ?? config('product_specs.h3000s');

    $gallery = $product->gallery_urls;
    if (count($gallery) <= 1) {
        $candidatePaths = array_filter([
            $seriesData['truck_render'] ?? null,
            $seriesData['hero_image'] ?? null,
            $seriesData['closer_look_image'] ?? null,
            $seriesData['section3']['cards'][0]['image'] ?? null,
            $seriesData['section3']['cards'][1]['image'] ?? null,
        ]);
        foreach ($candidatePaths as $relPath) {
            if (file_exists(public_path($relPath))) {
                $url = asset($relPath);
                if (! in_array($url, $gallery, true)) {
                    $gallery[] = $url;
                }
            }
            if (count($gallery) >= 5) {
                break;
            }
        }
    }

    if (! empty($product->specifications) && is_array($product->specifications)) {
        $specRows = $product->specifications;
    } else {
        $typeLower = strtolower($product->type ?? '');
        $isTractorHead = str_contains($typeLower, 'tractor') || str_contains($typeLower, 'head');
        $isMixer = str_contains($typeLower, 'tmc') || str_contains($typeLower, 'mixer');
        $isWaterTank = str_contains($typeLower, 'water tank') || str_contains($typeLower, 'tank');
        $isLowbed = str_contains($typeLower, 'lowbed');

        $specRows = collect($productSpecs['specs'] ?? [])
            ->map(function (array $row) use ($product, $isTractorHead, $isMixer, $isWaterTank, $isLowbed): array {
                if ($row['item'] === 'Drive Type' && ! empty($product->drive)) {
                    $row['value'] = $product->drive;
                } elseif ($row['item'] === 'Engine Model' && ! empty($product->engine)) {
                    $row['value'] = $product->engine;
                } elseif ($row['item'] === 'Dump Body Size') {
                    if ($isLowbed) {
                        $row = ['item' => 'Trailer / Deck Type', 'value' => 'Heavy-Duty Lowbed Semi-Trailer Hauler'];
                    } elseif ($isTractorHead) {
                        $row = ['item' => 'Coupling / Fifth Wheel', 'value' => 'JOST 50# / 90# Heavy-Duty Fifth Wheel'];
                    } elseif ($isMixer) {
                        $row = ['item' => 'Mixer Drum Volume', 'value' => '10 m³ – 12 m³ Heavy-Duty Mixing Drum (PTO)'];
                    } elseif ($isWaterTank) {
                        $row = ['item' => 'Tank Capacity', 'value' => '15.000L – 20.000L Carbon Steel + Sprinkler System'];
                    }
                }

                return $row;
            })
            ->values()
            ->all();
    }

    $relatedProducts = Product::with('truckSeries')
        ->where('is_active', true)
        ->where('id', '!=', $product->id)
        ->orderBy('order_column')
        ->limit(3)
        ->get();

    $site = SiteSetting::current();

    return view('pages.product-detail', compact(
        'product',
        'seriesKey',
        'seriesData',
        'productSpecs',
        'specRows',
        'gallery',
        'relatedProducts',
        'site'
    ));
})->name('produk.detail');

Route::get('/produk/{seriesKey}', function (string $seriesKey) {
    $seriesKeyLower = strtolower($seriesKey);
    $seriesDataKey = match ($seriesKeyLower) {
        'h3000s' => 'h3000',
        'x5000' => 'x3000',
        default => $seriesKeyLower,
    };
    $seriesData = config("series_data.{$seriesDataKey}");

    $seriesModel = TruckSeries::where('is_active', true)
        ->where(function ($q) use ($seriesKey) {
            $q->where('key', strtoupper($seriesKey))
                ->orWhere('name', strtoupper($seriesKey));
        })
        ->first();

    if (! $seriesData && ! $seriesModel) {
        abort(404);
    }

    $products = $seriesModel
        ? Product::where('truck_series_id', $seriesModel->id)->where('is_active', true)->orderBy('order_column')->get()
        : collect();

    $site = SiteSetting::current();
    $allSeries = TruckSeries::where('is_active', true)->orderBy('order_column')->get();

    return view('pages.series-detail', compact('seriesKeyLower', 'seriesData', 'seriesModel', 'products', 'site', 'allSeries'));
})->name('produk.series');

Route::get('/spareparts', function () {
    $site = SiteSetting::current();
    $settings = HomepageSetting::current();
    $spareparts = SparepartsSetting::current();
    $sparepartsConfig = config('spareparts');

    return view('pages.spareparts', compact('site', 'settings', 'spareparts', 'sparepartsConfig'));
})->name('spareparts');

Route::get('/layanan', function () {
    $services = Service::where('is_active', true)->orderBy('order_column')->get();
    $site = SiteSetting::current();
    $settings = HomepageSetting::current();
    $serviceSetting = ServiceSetting::current();
    $truckSeries = TruckSeries::where('is_active', true)->orderBy('order_column')->get();

    return view('pages.layanan', compact('services', 'site', 'settings', 'serviceSetting', 'truckSeries'));
})->name('layanan');

Route::get('/tentang-kami', function () {
    $site = SiteSetting::current();
    $settings = HomepageSetting::current();
    $about = AboutSetting::current();

    return view('pages.tentang-kami', compact('site', 'settings', 'about'));
})->name('tentang-kami');

Route::get('/blog', function () {
    $activeCategorySlug = request('kategori');
    $categories = BlogCategory::where('is_active', true)->orderBy('order_column')->get();
    $site = SiteSetting::current();
    $settings = HomepageSetting::current();

    $activeCategory = null;
    $featuredPost = null;

    if (! empty($activeCategorySlug)) {
        $activeCategory = $categories->firstWhere('slug', $activeCategorySlug);
        $regularPosts = Post::where('is_published', true)
            ->orderBy('published_at', 'desc')
            ->get()
            ->filter(function (Post $post) use ($activeCategorySlug, $activeCategory): bool {
                $postCatSlug = Str::slug((string) $post->category);
                if ($postCatSlug === $activeCategorySlug) {
                    return true;
                }

                return $activeCategory && strtolower(trim((string) $post->category)) === strtolower(trim($activeCategory->name));
            });

        $page = max(1, (int) request('page', 1));
        $perPage = 9;
        $paginated = new LengthAwarePaginator(
            $regularPosts->forPage($page, $perPage)->values(),
            $regularPosts->count(),
            $perPage,
            $page,
            ['path' => route('blog'), 'query' => request()->query()]
        );

        return view('pages.blog', [
            'featuredPost' => null,
            'regularPosts' => $paginated,
            'site' => $site,
            'settings' => $settings,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'activeCategorySlug' => $activeCategorySlug,
        ]);
    }

    $featuredPostModel = Post::where('is_published', true)
        ->where('is_featured', true)
        ->orderBy('published_at', 'desc')
        ->first()
        ?? Post::where('is_published', true)->orderBy('published_at', 'desc')->first();

    $regularPosts = Post::where('is_published', true)
        ->when($featuredPostModel, fn ($q) => $q->where('id', '!=', $featuredPostModel->id))
        ->orderBy('published_at', 'desc')
        ->paginate(9)
        ->withQueryString();

    $featuredPost = request()->integer('page', 1) <= 1 ? $featuredPostModel : null;

    return view('pages.blog', compact('featuredPost', 'regularPosts', 'site', 'settings', 'categories', 'activeCategory', 'activeCategorySlug'));
})->name('blog');

Route::get('/blog/tag/{slug}', function (string $slug) {
    $categories = BlogCategory::where('is_active', true)->orderBy('order_column')->get();
    $tagModel = BlogTag::where('slug', $slug)->first();

    $matchedPosts = Post::where('is_published', true)
        ->orderBy('published_at', 'desc')
        ->get()
        ->filter(function (Post $post) use ($slug, $tagModel): bool {
            foreach ($post->tags ?? [] as $tagName) {
                if (Str::slug((string) $tagName) === $slug) {
                    return true;
                }
                if ($tagModel && strtolower(trim((string) $tagName)) === strtolower(trim($tagModel->name))) {
                    return true;
                }
            }

            return false;
        });

    if (! $tagModel && $matchedPosts->isEmpty()) {
        abort(404);
    }

    $page = max(1, (int) request('page', 1));
    $perPage = 9;
    $regularPosts = new LengthAwarePaginator(
        $matchedPosts->forPage($page, $perPage)->values(),
        $matchedPosts->count(),
        $perPage,
        $page,
        ['path' => route('blog.tag', $slug), 'query' => request()->query()]
    );

    $activeTagName = $tagModel?->name ?? ucwords(str_replace('-', ' ', $slug));
    $site = SiteSetting::current();
    $settings = HomepageSetting::current();

    return view('pages.blog', [
        'featuredPost' => null,
        'regularPosts' => $regularPosts,
        'site' => $site,
        'settings' => $settings,
        'categories' => $categories,
        'activeCategory' => null,
        'activeCategorySlug' => null,
        'activeTagName' => $activeTagName,
        'activeTagSlug' => $slug,
    ]);
})->name('blog.tag');

Route::get('/blog/{slug}', function (string $slug) {
    $post = Post::where('slug', $slug)->where('is_published', true)->firstOrFail();
    $relatedPosts = Post::where('is_published', true)
        ->where('id', '!=', $post->id)
        ->orderByDesc('published_at')
        ->limit(4)
        ->get();
    $site = SiteSetting::current();

    return view('pages.blog-detail', compact('post', 'relatedPosts', 'site'));
})->name('blog.detail');

Route::get('/kontak', function () {
    $site = SiteSetting::current();
    $settings = HomepageSetting::current();
    $contact = ContactSetting::current();

    return view('pages.kontak', compact('site', 'settings', 'contact'));
})->name('kontak');

Route::post('/leads', [LeadController::class, 'store'])
    ->middleware('throttle:15,1')
    ->name('leads.store');

Route::get('/sitemap.xml', function () {
    $xml = Cache::remember('sitemap_xml', 3600, function (): string {
        $urls = [];

        $urls[] = ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'weekly'];
        $urls[] = ['loc' => route('produk'), 'priority' => '0.8', 'changefreq' => 'weekly'];
        $urls[] = ['loc' => route('layanan'), 'priority' => '0.8', 'changefreq' => 'monthly'];
        $urls[] = ['loc' => route('spareparts'), 'priority' => '0.8', 'changefreq' => 'monthly'];
        $urls[] = ['loc' => route('blog'), 'priority' => '0.8', 'changefreq' => 'daily'];
        $urls[] = ['loc' => route('tentang-kami'), 'priority' => '0.6', 'changefreq' => 'monthly'];
        $urls[] = ['loc' => route('kontak'), 'priority' => '0.6', 'changefreq' => 'monthly'];

        TruckSeries::where('is_active', true)->orderBy('order_column')->get()->each(function (TruckSeries $series) use (&$urls): void {
            $key = strtolower((string) ($series->key ?? $series->name));
            $urls[] = [
                'loc' => route('produk.series', $key),
                'lastmod' => $series->updated_at?->toAtomString(),
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        });

        Product::where('is_active', true)->orderBy('order_column')->get()->each(function (Product $product) use (&$urls): void {
            $urls[] = [
                'loc' => route('produk.detail', $product->slug),
                'lastmod' => $product->updated_at?->toAtomString(),
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        });

        Post::where('is_published', true)->orderByDesc('published_at')->get()->each(function (Post $post) use (&$urls): void {
            $urls[] = [
                'loc' => route('blog.detail', $post->slug),
                'lastmod' => ($post->updated_at ?? $post->published_at)?->toAtomString(),
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        });

        $lines = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        foreach ($urls as $item) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.e($item['loc']).'</loc>';
            if (! empty($item['lastmod'])) {
                $lines[] = '    <lastmod>'.e($item['lastmod']).'</lastmod>';
            }
            $lines[] = '    <changefreq>'.$item['changefreq'].'</changefreq>';
            $lines[] = '    <priority>'.$item['priority'].'</priority>';
            $lines[] = '  </url>';
        }
        $lines[] = '</urlset>';

        return implode("\n", $lines);
    });

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

Route::get('/robots.txt', function () {
    $isRawIp = filter_var(request()->getHost(), FILTER_VALIDATE_IP) !== false;
    $lines = ['User-agent: *'];

    if ($isRawIp) {
        $lines[] = 'Disallow: /';
    } else {
        $lines[] = 'Allow: /';
        $lines[] = 'Disallow: /admin';
        $lines[] = 'Disallow: /filament';
        $lines[] = 'Disallow: /livewire';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');
    }

    return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

require __DIR__.'/auth.php';
