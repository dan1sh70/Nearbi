<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncProductToSearch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $productId) {}

    public function handle(): void
    {
        Cache::increment('nearbi_search_version');

        $product = Product::with(['brand', 'category'])->find($this->productId);
        if (! $product) {
            return;
        }

        try {
            if ($product->shouldBeSearchable()) {
                $product->searchable();
            } else {
                $product->unsearchable();
            }
        } catch (Throwable $e) {
            Log::warning("Scout sync skipped for product {$this->productId}: " . $e->getMessage());
        }
    }
}
