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
    public function __construct(
        private OpenFoodFactsService $openFoodFactsService,
    ) {}

    /**
     * Lookup order:
     * 1. Nearbi's products table (barcode match)
     * 2. Cache (off:barcode:{ean13}) for both found and not_found
     * 3. Open Food Facts + fallback_sources
     * 4. Return suggestion without auto-saving
     * 5. Structured not_found or error result
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function findByBarcode(string $rawBarcode): BarcodeLookupResult
    {
        $cleanedRaw = preg_replace('/\s+/', '', $rawBarcode) ?? '';
        $ean13 = OpenFoodFactsService::validateAndNormalizeBarcode($rawBarcode);

        // 1. Local Nearbi products table
        $localProduct = Product::with(['brand', 'category'])
            ->whereIn('barcode', array_values(array_unique([$ean13, $cleanedRaw])))
            ->where('is_active', true)
            ->first();

        if ($localProduct) {
            return BarcodeLookupResult::foundLocal($localProduct);
        }

        // 2. Cache check
        $cacheKey = "off:barcode:{$ean13}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            if (($cached['status'] ?? null) === 'found' && is_array($cached['data'] ?? null)) {
                $dto = ExternalProductData::fromArray($cached['data']);

                return BarcodeLookupResult::foundExternal($dto, $dto->source);
            }

            if (($cached['status'] ?? null) === 'not_found') {
                return BarcodeLookupResult::notFound();
            }
        }

        // 3. External Open Food Facts + fallbacks
        $result = $this->openFoodFactsService->lookupWithFallbacks($ean13);

        if ($result->status === 'found' && $result->data !== null) {
            $ttl = max(60, (int) config('services.openfoodfacts.cache_ttl', 604800));
            Cache::put($cacheKey, [
                'status' => 'found',
                'data' => $result->data->toArray(),
            ], $ttl);
        } elseif ($result->status === 'not_found') {
            Cache::put($cacheKey, [
                'status' => 'not_found',
            ], 3600);
        }

        return $result;
    }

    /**
     * Persist an external product suggestion as an unverified Nearbi Product and queue image download.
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

        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $category->id,
            'brand_id' => $brandId,
            'name' => $data->name,
            'slug' => $slug,
            'description' => $data->description,
            'unit' => $data->unit,
            'barcode' => $data->barcode,
            'images' => [],
            'image_url' => $data->imageUrl,
            'tags' => $data->tags,
            'meta' => $meta,
            'source' => $data->source,
            'is_active' => true,
            'is_verified' => false,
            'created_by' => $createdBy,
        ]));

        if (filled($data->imageUrl)) {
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
