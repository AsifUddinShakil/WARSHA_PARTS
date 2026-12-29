<?php

namespace App\Providers;

use App\Services\Monitoring\CheckRegistry;
use App\Services\Monitoring\Checks\CarsWithoutFitments;
use App\Services\Monitoring\Checks\CarsWithoutPrices;
use App\Services\Monitoring\Checks\MonitorCheck;
use App\Services\Monitoring\Checks\PartsWithoutDescription;
use App\Services\Monitoring\Checks\PartsWithoutPhotos;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->tag([
            PartsWithoutDescription::class,
            PartsWithoutPhotos::class,
            CarsWithoutPrices::class,
            CarsWithoutFitments::class,
        ], MonitorCheck::class);

        $this->app->bind(CheckRegistry::class, fn ($app) => new CheckRegistry($app->tagged(MonitorCheck::class)));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
