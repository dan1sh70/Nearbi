<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\ProductUploadJob;
use App\Models\ShopListing;
use App\Services\CatalogueService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ProcessCsvUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $uploadJobId) {}

    public function handle(): void
    {
        $job = ProductUploadJob::find($this->uploadJobId);
        if (! $job) {
            return;
        }

        $job->update(['status' => 'processing']);

        try {
            $fullPath = Storage::disk('local')->path($job->file_path);
            $sheets = Excel::toArray(new class {}, $fullPath);
            $rows = $sheets[0] ?? [];

            if (count($rows) <= 1) {
                $job->update([
                    'status' => 'completed',
                    'total_rows' => 0,
                    'processed_rows' => 0,
                    'failed_rows' => 0,
                ]);

                return;
            }

            $headers = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows));
            $total = count($rows);
            $processed = 0;
            $failed = 0;
            $errors = [];

            foreach ($rows as $index => $rawRow) {
                $rowNumber = $index + 2;
                $row = [];
                foreach ($headers as $colIdx => $key) {
                    $row[$key] = isset($rawRow[$colIdx]) ? trim((string) $rawRow[$colIdx]) : null;
                }

                $barcode = $row['barcode'] ?? null;
                $productName = $row['product_name'] ?? null;
                $price = isset($row['price']) && is_numeric($row['price']) ? (float) $row['price'] : null;
                $stockQty = isset($row['stock_quantity']) && is_numeric($row['stock_quantity']) ? (int) $row['stock_quantity'] : 0;
                $discountType = in_array($row['discount_type'] ?? '', ['none', 'percent', 'flat'], true)
                    ? $row['discount_type']
                    : 'none';
                $discountValue = isset($row['discount_value']) && is_numeric($row['discount_value']) ? (float) $row['discount_value'] : 0;

                if ($price === null || $price <= 0) {
                    $failed++;
                    $errors[] = ['row' => $rowNumber, 'reason' => 'Invalid or missing price.'];
                    continue;
                }

                $product = null;
                if (! empty($barcode)) {
                    $product = Product::where('barcode', $barcode)->first();

                    if (! $product && ! RateLimiter::tooManyAttempts('csv-barcode-lookup', 60)) {
                        RateLimiter::hit('csv-barcode-lookup', 60);
                        try {
                            $catalogueService = app(CatalogueService::class);
                            $lookupResult = $catalogueService->findByBarcode($barcode);
                            if ($lookupResult->status === 'found') {
                                $product = $lookupResult->product
                                    ?? $catalogueService->createFromExternalData($lookupResult->data, $job->shop?->user_id);
                            }
                        } catch (Throwable) {
                            // Fall through to name lookup / error logging
                        }
                    }
                }

                if (! $product && ! empty($productName)) {
                    $product = Product::where('name', 'like', $productName)
                        ->orWhere('name', 'like', "%{$productName}%")
                        ->first();
                }

                if (! $product) {
                    $failed++;
                    $errors[] = [
                        'row' => $rowNumber,
                        'barcode' => $barcode,
                        'product_name' => $productName,
                        'reason' => 'No matching product found in catalogue.',
                    ];
                    continue;
                }

                ShopListing::updateOrCreate(
                    [
                        'shop_id' => $job->shop_id,
                        'product_id' => $product->id,
                    ],
                    [
                        'price' => $price,
                        'discount_type' => $discountType,
                        'discount_value' => $discountValue,
                        'stock_quantity' => max(0, $stockQty),
                        'stock_status' => $stockQty > 0 ? 'in_stock' : 'out_of_stock',
                        'is_active' => true,
                        'last_confirmed_at' => now(),
                    ]
                );

                $processed++;
            }

            Cache::increment('nearbi_search_version');

            $job->update([
                'status' => 'completed',
                'total_rows' => $total,
                'processed_rows' => $processed,
                'failed_rows' => $failed,
                'error_log' => $errors,
            ]);
        } catch (Throwable $e) {
            $job->update([
                'status' => 'failed',
                'error_log' => [['row' => 0, 'reason' => $e->getMessage()]],
            ]);
        }
    }
}
