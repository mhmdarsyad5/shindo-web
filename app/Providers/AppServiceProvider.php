<?php

namespace App\Providers;

use App\Http\View\Composers\SeoComposer;
use App\Models\AboutSetting;
use App\Models\ActivityLog;
use App\Models\ContactSetting;
use App\Models\HomepageSetting;
use App\Models\Lead;
use App\Models\Post;
use App\Models\Product;
use App\Models\Seo;
use App\Models\Service;
use App\Models\ServiceSetting;
use App\Models\SiteSetting;
use App\Models\SparepartsSetting;
use App\Models\TruckSeries;
use App\Models\User;
use App\Observers\ModelActivityObserver;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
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

        $observedModels = [
            Post::class,
            Product::class,
            TruckSeries::class,
            Service::class,
            SiteSetting::class,
            HomepageSetting::class,
            AboutSetting::class,
            ContactSetting::class,
            ServiceSetting::class,
            SparepartsSetting::class,
            Seo::class,
            Lead::class,
            User::class,
        ];

        foreach ($observedModels as $modelClass) {
            $modelClass::observe(ModelActivityObserver::class);
        }

        Event::listen(Login::class, function (Login $event): void {
            try {
                /** @var User $user */
                $user = $event->user;
                ActivityLog::record('LOGIN', 'User berhasil login ke panel admin: '.$user->name, $user, $user->id);
            } catch (\Throwable) {
                // Ignore during console/migration runs.
            }
        });
    }
}
