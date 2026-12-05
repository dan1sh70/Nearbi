<?php

namespace App\Services;

use App\Jobs\ProcessCsvUpload;
use App\Models\Product;
use App\Models\ProductUploadJob;
use App\Models\Shop;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Throwable;

class UploadService
{
    public function lookupByBarcode(string $barcode): ?Product
    {
        return Product::with(['brand', 'category'])
            ->where('barcode', $barcode)
            ->where('is_active', true)
            ->first();
    }

    public function queueSpreadsheetImport(Shop $shop, UploadedFile $file): ProductUploadJob
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $type = $ext === 'csv' ? 'csv' : 'excel';
        $path = $file->store('uploads', 'local');

        $job = ProductUploadJob::create([
            'shop_id' => $shop->id,
            'file_path' => $path,
            'type' => $type,
            'status' => 'pending',
        ]);

        ProcessCsvUpload::dispatch($job->id);

        return $job;
    }

    /**
     * Send image to AI microservice and flag matches below confidence threshold.
     *
     * @throws \RuntimeException when AI service is unreachable
     */
    public function scanImage(UploadedFile $image): array
    {
        $baseUrl = rtrim((string) config('nearbi.ai.service_url'), '/');
        $threshold = (float) config('nearbi.ai.confidence_threshold', 0.70);

        if (empty($baseUrl)) {
            throw new \RuntimeException('AI recognition service is not configured.');
        }

        try {
            $response = Http::timeout(10)
                ->attach('file', fopen($image->getRealPath(), 'r'), $image->getClientOriginalName())
                ->post("{$baseUrl}/recognize");
        } catch (Throwable $e) {
            throw new \RuntimeException('AI recognition service is currently unreachable.', 0, $e);
        }

        if (! $response->successful()) {
            throw new \RuntimeException('AI recognition service returned an error.');
        }

        $suggestions = $response->json();
        if (! is_array($suggestions)) {
            return [];
        }

        return collect($suggestions)->map(function (array $item) use ($threshold) {
            $confidence = (float) ($item['confidence'] ?? 0);
            $matchedProduct = null;

            if (! empty($item['barcode'])) {
                $matchedProduct = Product::where('barcode', $item['barcode'])->first();
            }
            if (! $matchedProduct && ! empty($item['product_name'])) {
                $matchedProduct = Product::where('name', 'like', "%{$item['product_name']}%")->first();
            }

            return [
                'product_name' => $item['product_name'] ?? null,
                'barcode' => $item['barcode'] ?? null,
                'confidence' => $confidence,
                'needs_review' => $confidence < $threshold,
                'matched_product_id' => $matchedProduct?->id,
            ];
        })->values()->all();
    }
}
