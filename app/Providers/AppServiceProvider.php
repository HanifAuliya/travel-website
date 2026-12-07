<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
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
        // Query N+1 (relasi dimuat satu per satu di dalam loop) langsung jadi error saat develop/tes,
        // supaya ketahuan sebelum sampai ke hosting. Di produksi tetap jalan seperti biasa.
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
