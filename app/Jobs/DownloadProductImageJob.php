<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DownloadProductImageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public int $productId) {}

    public function handle(): void
    {
        $product = Product::find($this->productId);
        if (! $product || empty($product->image_url)) {
            return;
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => config('services.openfoodfacts.user_agent'),
            ])->timeout((int) config('services.openfoodfacts.timeout', 5))->get($product->image_url);

            if (! $response->successful()) {
                return;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            $ext = match (true) {
                str_contains($contentType, 'png') => 'png',
                str_contains($contentType, 'webp') => 'webp',
                default => 'jpg',
            };

            $filename = ($product->barcode ?: $product->id) . '-' . Str::random(6) . '.' . $ext;
            Storage::disk('products')->put($filename, $response->body());

            $localUrl = Storage::disk('products')->url($filename);
            $product->update([
                'images' => [$localUrl],
            ]);
        } catch (Throwable $e) {
            Log::warning('Failed to download external product image.', [
                'product_id' => $this->productId,
                'image_url' => $product->image_url,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
