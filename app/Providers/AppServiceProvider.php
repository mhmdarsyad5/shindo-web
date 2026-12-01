<?php

namespace App\Providers;

use App\Http\View\Composers\SeoComposer;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('*', function ($view): void {
            if (! $view->offsetExists('site')) {
                $view->with('site', SiteSetting::current());
            }
        });

        View::composer(['welcome', 'pages.*'], SeoComposer::class);
    }
}
