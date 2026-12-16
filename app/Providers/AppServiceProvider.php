<?php

namespace App\Providers;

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
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        date_default_timezone_set($timezone);
        \Carbon\Carbon::setLocale((string) config('app.locale', 'id'));
        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
        \App\Models\Permohonan::observe(\App\Observers\PermohonanObserver::class);
        //
    }
}
