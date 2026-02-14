<?php

namespace App\Providers;

use App\Models\Product;
use App\Observers\ProductObserver;
use App\Services\StorageService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(StorageService::class, function () {
            return new StorageService(Storage::disk(config('filesystems.default')));
        });
    }

    public function boot(): void
    {
        Product::observe(ProductObserver::class);
    }
}
