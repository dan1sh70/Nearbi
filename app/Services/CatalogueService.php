<?php

namespace App\Services;

use App\DTOs\BarcodeLookupResult;
use App\DTOs\ExternalProductData;
use App\Jobs\DownloadProductImageJob;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CatalogueService
{
    private const IMAGE_LICENSED_SOURCES = [
        'openfoodfacts',
        'openbeautyfacts',
        'openproductsfacts',
    ];

    public function __construct(
        private OpenFoodFactsService $openFoodFactsService,
        private UpcItemDbService $upcItemDbService,
        private WebSearchFallbackService $webSearchFallbackService,
    ) {}

    /**
     * Lookup chain (stopping at first hit):
     * 1. Local products table
     * 2. Cache (off:barcode:{ean13})
     * 3. Open Food Facts -> Open Beauty Facts -> Open Products Facts
     * 4. UPCitemdb (trial or v1 with quota)
     * 5. Optional WebSearchFallback (Brave Search)
     * 6. not_found (cached for 1 hour)
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function findByBarcode(string $rawBarcode): BarcodeLookupResult
    {
        $cleanedRaw = preg_replace('/\s+/', '', $rawBarcode) ?? '';
        $ean13 = OpenFoodFactsService::validateAndNormalizeBarcode($rawBarcode);
        $attempts = [];

        // 1. Local Nearbi products table
        $localProduct = Product::with(['brand', 'category'])
            ->whereIn('barcode', array_values(array_unique([$ean13, $cleanedRaw])))
            ->where('is_active', true)
            ->first();

        if ($localProduct) {
            $attempts[] = ['source' => 'nearbi', 'status' => 'hit', 'reason' => 'local_db_match'];

            return BarcodeLookupResult::foundLocal($localProduct, $attempts);
        }
        $attempts[] = ['source' => 'nearbi', 'status' => 'not_found', 'reason' => 'not_in_local_db'];

        // 2. Cache check
        $cacheKey = "off:barcode:{$ean13}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            if (($cached['status'] ?? null) === 'found' && is_array($cached['data'] ?? null)) {
                $dto = ExternalProductData::fromArray($cached['data']);
                $attempts[] = ['source' => 'cache', 'status' => 'hit', 'reason' => 'cached_' . $dto->source];

                return BarcodeLookupResult::foundExternal($dto, $dto->source, $attempts);
            }

            if (($cached['status'] ?? null) === 'not_found') {
                $attempts[] = ['source' => 'cache', 'status' => 'not_found', 'reason' => 'cached_not_found'];

                return BarcodeLookupResult::notFound(lookupAttempts: $attempts);
            }
        }
        $attempts[] = ['source' => 'cache', 'status' => 'miss', 'reason' => 'cache_miss'];

        // 3. Open Food Facts family (OFF -> Open Beauty Facts -> Open Products Facts)
        $offResult = $this->openFoodFactsService->lookupWithFallbacks($ean13);
        $attempts = array_merge($attempts, $offResult->lookupAttempts);

        if ($offResult->status === 'found' && $offResult->data !== null) {
            $this->cacheFound($cacheKey, $offResult->data);

            return $offResult->withAttempts($attempts);
        }

        if ($offResult->status === 'error') {
            return $offResult->withAttempts($attempts);
        }

        // 4. UPCitemdb
        $upcResult = $this->upcItemDbService->lookup($ean13);
        $attempts = array_merge($attempts, $upcResult->lookupAttempts);

        if ($upcResult->status === 'found' && $upcResult->data !== null) {
            $this->cacheFound($cacheKey, $upcResult->data);

            return $upcResult->withAttempts($attempts);
        }

        // 5. Optional WebSearchFallback (Brave)
        $webResult = $this->webSearchFallbackService->lookup($ean13);
        $attempts = array_merge($attempts, $webResult->lookupAttempts);

        if ($webResult->status === 'found' && $webResult->data !== null) {
            $this->cacheFound($cacheKey, $webResult->data);

            return $webResult->withAttempts($attempts);
        }

        // 6. Cache not_found for 1 hour so repeated scans don't burn quota
        Cache::put($cacheKey, ['status' => 'not_found'], 3600);

        return BarcodeLookupResult::notFound(lookupAttempts: $attempts);
    }

    private function cacheFound(string $cacheKey, ExternalProductData $data): void
    {
        $ttl = max(60, (int) config('services.openfoodfacts.cache_ttl', 604800));
        Cache::put($cacheKey, [
            'status' => 'found',
            'data' => $data->toArray(),
        ], $ttl);
    }

    /**
     * Persist an external product suggestion as an unverified Nearbi Product.
     * Images are only downloaded from sources whose licence permits it (OFF family).
     */
    public function createFromExternalData(ExternalProductData $data, ?int $createdBy = null): Product
    {
        $existing = Product::where('barcode', $data->barcode)->first();
        if ($existing) {
            return $existing;
        }

        $brandId = null;
        if (filled($data->brand)) {
            $brandSlug = Str::slug($data->brand) ?: 'brand-' . Str::random(5);
            $brand = Brand::firstOrCreate(
                ['slug' => $brandSlug],
                ['name' => $data->brand, 'is_active' => true]
            );
            $brandId = $brand->id;
        }

        [$category, $categoryNeedsReview] = $this->resolveCategoryFromTags($data->tags);

        $baseSlug = Str::slug($data->name . ' ' . ($data->unit ?? ''));
        $slug = $baseSlug ?: 'product-' . $data->barcode;
        $counter = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $meta = $data->meta;
        if ($data->needsReview || $categoryNeedsReview) {
            $meta['needs_review'] = true;
        }

        $allowsImageDownload = in_array($data->source, self::IMAGE_LICENSED_SOURCES, true);
        $storedImageUrl = $allowsImageDownload ? $data->imageUrl : null;

        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $category->id,
            'brand_id' => $brandId,
            'name' => $data->name,
            'slug' => $slug,
            'description' => $data->description,
            'unit' => $data->unit,
            'barcode' => $data->barcode,
            'images' => [],
            'image_url' => $storedImageUrl,
            'tags' => $data->tags,
            'meta' => $meta,
            'source' => $data->source,
            'is_active' => true,
            'is_verified' => false,
            'created_by' => $createdBy,
        ]));

        if ($allowsImageDownload && filled($storedImageUrl)) {
            DownloadProductImageJob::dispatch($product->id);
        }

        return $product;
    }

    /**
     * Map external tags to a Nearbi Category via keyword map, or fall back to Uncategorized.
     *
     * @return array{0: Category, 1: bool}
     */
    public function resolveCategoryFromTags(array $tags): array
    {
        $keywordMap = (array) config('nearbi.barcode.category_keywords', []);
        $haystack = strtolower(implode(' ', $tags));

        if ($haystack !== '') {
            foreach ($keywordMap as $catSlug => $keywords) {
                foreach ((array) $keywords as $kw) {
                    if (str_contains($haystack, strtolower((string) $kw))) {
                        $cat = Category::where('slug', $catSlug)->first();
                        if ($cat) {
                            return [$cat, false];
                        }
                    }
                }
            }
        }

        $uncategorized = Category::firstOrCreate(
            ['slug' => 'uncategorized'],
            ['name' => 'Uncategorized', 'is_active' => true, 'sort_order' => 999]
        );

        return [$uncategorized, true];
    }
}
