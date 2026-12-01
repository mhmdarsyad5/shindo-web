<?php

use App\Models\Post;
use App\Models\Product;
use App\Models\Seo;
use App\Models\SiteSetting;
use App\Models\TruckSeries;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

test('seo model normalizes page to lowercase and invalidates cache on save', function () {
    Cache::put('seo_produk', 'stale-value', 600);

    $seo = Seo::create([
        'page' => '  PRODUK  ',
        'meta_title' => 'Katalog SHACMAN Custom',
        'meta_description' => 'Deskripsi katalog custom',
    ]);

    expect($seo->page)->toBe('produk');
    expect(Cache::has('seo_produk'))->toBeFalse();
});

test('homepage renders cms seo metadata and json-ld schema', function () {
    Seo::create([
        'page' => 'home',
        'meta_title' => 'SHINDO Custom Home SEO',
        'meta_description' => 'Meta deskripsi custom untuk homepage SHINDO.',
        'meta_keywords' => 'shacman, shindo, dump truck',
    ]);

    $response = $this->get('http://shindo.id/');

    $response->assertStatus(200);
    $response->assertSee('<title>SHINDO Custom Home SEO</title>', false);
    $response->assertSee('Meta deskripsi custom untuk homepage SHINDO.', false);
    $response->assertSee('name="robots" content="index, follow"', false);
    $response->assertSee('property="og:type" content="website"', false);
    $response->assertSee('"@type":"Organization"', false);
    $response->assertSee('PT Shindo Tractors Adiperkasa - Cabang Balikpapan', false);
});

test('raw ip host enforces noindex and disallow all in robots.txt', function () {
    $homeResponse = $this->get('http://187.127.116.252/');
    $homeResponse->assertStatus(200);
    $homeResponse->assertSee('name="robots" content="noindex, nofollow"', false);

    $robotsIp = $this->get('http://187.127.116.252/robots.txt');
    $robotsIp->assertStatus(200);
    $robotsIp->assertSee('Disallow: /', false);

    $robotsDomain = $this->get('http://shindo.id/robots.txt');
    $robotsDomain->assertStatus(200);
    $robotsDomain->assertSee('Allow: /', false);
    $robotsDomain->assertSee('Disallow: /admin', false);
    $robotsDomain->assertSee('Sitemap:', false);
});

test('canonical url keeps meaningful filter query and strips tracking params', function () {
    $response = $this->get('http://shindo.id/produk?seri=x3000&utm_source=google&fbclid=123');

    $response->assertStatus(200);
    $response->assertSee('rel="canonical" href="http://shindo.id/produk?seri=x3000"', false);
    $response->assertDontSee('utm_source', false);
});

test('sitemap xml renders active series, products, and published posts only', function () {
    $series = TruckSeries::create([
        'key' => 'X3000',
        'name' => 'X3000',
        'is_active' => true,
        'order_column' => 1,
    ]);

    Product::create([
        'truck_series_id' => $series->id,
        'name' => 'SHACMAN X3000 Dump',
        'slug' => 'shacman-x3000-dump',
        'is_active' => true,
        'order_column' => 1,
    ]);

    Post::create([
        'title' => 'Artikel Publish',
        'slug' => 'artikel-publish',
        'is_published' => true,
        'published_at' => now(),
    ]);

    Post::create([
        'title' => 'Artikel Draft',
        'slug' => 'artikel-draft',
        'is_published' => false,
    ]);

    $response = $this->get('/sitemap.xml');

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $response->assertSee('/produk/x3000', false);
    $response->assertSee('/produk/unit/shacman-x3000-dump', false);
    $response->assertSee('/blog/artikel-publish', false);
    $response->assertDontSee('/blog/artikel-draft', false);
});

test('authenticated admin can access seo resource in filament', function () {
    $user = User::factory()->admin()->create();
    $seo = Seo::create([
        'page' => 'kontak',
        'meta_title' => 'Kontak SHINDO',
    ]);

    $this->actingAs($user)->get('/admin/seos')->assertStatus(200)->assertSee('kontak');
    $this->actingAs($user)->get("/admin/seos/{$seo->id}/edit")->assertStatus(200);
});

test('blog detail page renders post seo metadata, og article, and blogposting json-ld', function () {
    $post = Post::create([
        'title' => 'Panduan Perawatan Mesin Weichai',
        'slug' => 'panduan-perawatan-mesin-weichai',
        'excerpt' => 'Ringkasan perawatan mesin Weichai.',
        'content' => '<p>Konten lengkap artikel.</p>',
        'seo_title' => 'Custom SEO Title Artikel Weichai',
        'seo_description' => 'Custom SEO Description Artikel Weichai.',
        'seo_keywords' => 'weichai, shacman, perawatan',
        'is_published' => true,
        'published_at' => now(),
    ]);

    $response = $this->get('http://shindo.id/blog/'.$post->slug);

    $response->assertStatus(200);
    $response->assertSee('<title>Custom SEO Title Artikel Weichai</title>', false);
    $response->assertSee('Custom SEO Description Artikel Weichai.', false);
    $response->assertSee('weichai, shacman, perawatan', false);
    $response->assertSee('property="og:type" content="article"', false);
    $response->assertSee('"@type":"BlogPosting"', false);
    $response->assertSee('"@type":"BreadcrumbList"', false);
});

test('site setting extracts gsc token and renders gsc, gtm, and ga4 tags on frontend', function () {
    $site = SiteSetting::current();
    $site->update([
        'gsc_verification_code' => '<meta name="google-site-verification" content="verify-token-xyz" />',
        'gtm_id' => ' gtm-abc1234 ',
        'ga4_measurement_id' => ' g-99887766 ',
    ]);

    expect($site->fresh()->gsc_verification_code)->toBe('verify-token-xyz');
    expect($site->fresh()->gtm_id)->toBe('GTM-ABC1234');
    expect($site->fresh()->ga4_measurement_id)->toBe('G-99887766');

    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertSee('name="google-site-verification" content="verify-token-xyz"', false);
    $response->assertSee('GTM-ABC1234', false);
    $response->assertSee('https://www.googletagmanager.com/ns.html?id=GTM-ABC1234', false);
    $response->assertSee('https://www.googletagmanager.com/gtag/js?id=G-99887766', false);
});
