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
        // On the driver host, generate URLs on that host so session cookies and API calls stay together.
        $driverDomain = config('altoque_driver.domain');
        if ($driverDomain && ! $this->app->runningInConsole() && request()->getHost() === $driverDomain) {
            URL::forceRootUrl(request()->getSchemeAndHttpHost());
        }
    }
}
