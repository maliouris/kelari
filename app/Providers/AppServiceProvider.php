<?php

namespace App\Providers;

use App\Models\Product;
use App\Observers\ProductObserver;
use App\Services\ExpiryScheduler;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ExpiryScheduler::class);
    }

    public function boot(): void
    {
        Product::observe(ProductObserver::class);
    }
}
