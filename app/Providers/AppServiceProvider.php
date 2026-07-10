<?php

namespace App\Providers;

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
        // Ensure generated URLs (route(), url(), redirects) use the correct
        // scheme/host when the app is served behind a reverse proxy such as
        // the host nginx that fronts the Docker container. Without this,
        // Laravel can occasionally build URLs against the wrong host and
        // authenticated users end up on the bare parent domain instead of
        // the intended subdomain.
        if ($appUrl = config('app.url')) {
            URL::forceRootUrl($appUrl);

            if (str_starts_with($appUrl, 'https://')) {
                URL::forceScheme('https');
            }
        }
    }
}

