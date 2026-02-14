<?php

namespace App\Jobs;

use App\Models\Product;
use App\Services\ElasticsearchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncProductToElasticsearchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private readonly string $action,
        private readonly int $productId,
        private ?Product $product = null,
    ) {
        $this->onQueue('default');
    }

    public function handle(ElasticsearchService $elasticsearch): void
    {
        try {
            if ($this->action === 'index' && $this->product) {
                $elasticsearch->indexProduct($this->product);
            } elseif ($this->action === 'delete') {
                $elasticsearch->deleteProduct($this->productId);
            }
        } catch (\Throwable $e) {
            Log::error('SyncProductToElasticsearchJob failed', [
                'action' => $this->action,
                'product_id' => $this->productId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
