<?php

namespace App\Providers;

use App\Services\BusinessSettings;
use Illuminate\Pagination\Paginator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BusinessSettings::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        RateLimiter::for('bulk-print', fn (Request $request) => Limit::perMinute(10)->by((string) $request->user()?->id));
        RateLimiter::for('financial-reports', fn (Request $request) => Limit::perMinute(30)->by((string) $request->user()?->id));

        View::composer('*', function ($view) {
            $view->with('businessSettings', app(BusinessSettings::class)->all());
        });
    }
}
