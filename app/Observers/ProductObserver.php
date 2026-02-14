<?php

namespace App\Observers;

use App\Jobs\SyncProductToElasticsearchJob;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class ProductObserver
{
    public function created(Product $product): void
    {
        SyncProductToElasticsearchJob::dispatch('index', $product->id, $product->fresh());
    }

    public function updated(Product $product): void
    {
        SyncProductToElasticsearchJob::dispatch('index', $product->id, $product->fresh());
        $this->invalidateProductCache($product->id);
    }

    public function deleted(Product $product): void
    {
        SyncProductToElasticsearchJob::dispatch('delete', $product->id);
        $this->invalidateProductCache($product->id);
    }

    private function invalidateProductCache(int $productId): void
    {
        Cache::forget('product:'.$productId);

        if (config('cache.default') === 'redis') {
            try {
                Cache::tags(['search:products'])->flush();
            } catch (\Throwable) {
                // driver pode não suportar tags (ex.: array em testes)
            }
        }
    }
}
