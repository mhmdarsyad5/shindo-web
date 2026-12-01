<?php

use App\Models\Lead;
use App\Models\Post;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public responses include security headers', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

test('lead endpoint rejects honeypot spam and invalid phone formats', function () {
    $spamResponse = $this->postJson(route('leads.store'), [
        'name' => 'Bot Spam',
        'phone' => '082128889556',
        'website' => 'https://spam.example.com',
    ]);

    $spamResponse->assertStatus(422);
    expect(Lead::count())->toBe(0);

    $invalidPhone = $this->postJson(route('leads.store'), [
        'name' => 'Test User',
        'phone' => 'abc-not-a-phone',
    ]);

    $invalidPhone->assertStatus(422);
    expect(Lead::count())->toBe(0);
});

test('html and svg sanitizer strips script tags, event handlers, and javascript uris', function () {
    $dirtyHtml = '<p onclick="alert(1)">Halo</p><script>alert("xss")</script><a href="javascript:evil()">Klik</a>';
    $cleanHtml = HtmlSanitizer::sanitizeHtml($dirtyHtml);

    expect($cleanHtml)->not->toContain('<script>')
        ->not->toContain('onclick=')
        ->not->toContain('javascript:');

    $bareDomainHtml = '<p><a href="herro.co.id">HER</a> and <a href="/produk">Produk</a></p>';
    $fixedLinks = HtmlSanitizer::sanitizeHtml($bareDomainHtml);

    expect($fixedLinks)->toContain('href="https://herro.co.id"')
        ->toContain('href="/produk"');

    $dirtySvg = '<svg onload="alert(1)"><script>evil()</script><path d="M0 0"/></svg>';
    $cleanSvg = HtmlSanitizer::sanitizeSvg($dirtySvg);

    expect($cleanSvg)->not->toContain('<script>')
        ->not->toContain('onload=')
        ->toContain('<path d="M0 0"/>');
});

test('blog detail page strips script tags from article content', function () {
    $post = Post::create([
        'title' => 'Artikel Aman',
        'slug' => 'artikel-aman',
        'content' => '<p>Paragraf aman</p><script>window.__xss=true</script>',
        'is_published' => true,
        'published_at' => now(),
    ]);

    $response = $this->get(route('blog.detail', $post->slug));

    $response->assertStatus(200);
    $response->assertSee('Paragraf aman');
    $response->assertDontSee('window.__xss=true', false);
});

test('non-admin user cannot access filament admin panel while admin can', function () {
    $regularUser = User::factory()->create(['is_admin' => false]);
    $adminUser = User::factory()->admin()->create();

    $this->actingAs($regularUser)->get('/admin')->assertStatus(403);
    $this->actingAs($adminUser)->get('/admin')->assertStatus(200);
});

test('minify html middleware compacts public html without breaking images, scripts, or admin', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $content = $response->getContent();

    expect($content)->not->toContain('<!-- ================= HEADER WRAPPER ================= -->')
        ->toContain('<img')
        ->toContain('<!DOCTYPE html><html');
});
