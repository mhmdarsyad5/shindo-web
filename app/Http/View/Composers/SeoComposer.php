<?php

namespace App\Http\View\Composers;

use App\Models\Seo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class SeoComposer
{
    /**
     * Route name to SEO page key mapping.
     *
     * @var array<string, string>
     */
    protected array $routeMap = [
        'home' => 'home',
        'produk' => 'produk',
        'produk.series' => 'produk',
        'produk.detail' => 'produk',
        'layanan' => 'layanan',
        'spareparts' => 'spareparts',
        'tentang-kami' => 'tentang-kami',
        'blog' => 'blog',
        'blog.tag' => 'blog',
        'blog.detail' => 'blog',
        'kontak' => 'kontak',
    ];

    /**
     * Bind SEO data to the view.
     */
    public function compose(View $view): void
    {
        if ($view->offsetExists('pageSeo')) {
            return;
        }

        $routeName = Route::currentRouteName();
        $pageKey = $this->routeMap[$routeName] ?? null;

        if (! $pageKey) {
            return;
        }

        $pageSeo = Cache::remember("seo_{$pageKey}", 600, function () use ($pageKey): ?Seo {
            return Seo::where('page', $pageKey)->first();
        });

        $view->with('pageSeo', $pageSeo);
    }
}
