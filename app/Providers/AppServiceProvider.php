<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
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
        Paginator::useBootstrapFive();

        // Paksa skema HTTPS otomatis saat aplikasi berjalan di balik HTTPS proxy (ngrok / hosting)
        $appUrl = (string) config('app.url', '');
        $forwardedProto = request()->header('X-Forwarded-Proto');
        if (str_starts_with($appUrl, 'https://') || $forwardedProto === 'https') {
            URL::forceScheme('https');
        }
    }
}
