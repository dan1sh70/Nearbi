<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopListing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SearchService
{
    /**
     * Search products via Scout (Meilisearch) with MySQL LIKE + FULLTEXT fallback.
     *
     * @return Collection<int, Product>
     */
    public function searchProducts(string $query, array $filters = [], int $limit = 100): Collection
    {
        $categoryId = $filters['category_id'] ?? null;
        $brandId = $filters['brand_id'] ?? null;

        try {
            $scoutIds = Product::search($query)
                ->when($categoryId, fn ($s, $v) => $s->where('category_id', (int) $v))
                ->when($brandId, fn ($s, $v) => $s->where('brand_id', (int) $v))
                ->take($limit)
                ->keys()
                ->all();

            if (! empty($scoutIds)) {
                $orderMap = array_flip($scoutIds);

                return Product::with(['brand', 'category'])
                    ->whereIn('id', $scoutIds)
                    ->where('is_active', true)
                    ->get()
                    ->sortBy(fn (Product $p) => $orderMap[$p->id] ?? PHP_INT_MAX)
                    ->values();
            }

            // If Scout returned 0 results using collection/null driver, also check DB fallback
            // only if driver is not meilisearch, or return empty collection.
            if (config('scout.driver') === 'meilisearch') {
                return collect();
            }
        } catch (Throwable $e) {
            Log::warning('Scout search failed, falling back to MySQL: ' . $e->getMessage());
        }

        return $this->mysqlFallbackSearch($query, $categoryId, $brandId, $limit);
    }

    /**
     * MySQL LIKE + FULLTEXT fallback search.
     *
     * @return Collection<int, Product>
     */
    public function mysqlFallbackSearch(string $query, ?int $categoryId = null, ?int $brandId = null, int $limit = 100): Collection
    {
        $trimmed = trim($query);
        if ($trimmed === '') {
            return collect();
        }

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $trimmed) . '%';
        $words = array_values(array_filter(preg_split('/\s+/', $trimmed) ?: []));

        return Product::with(['brand', 'category'])
            ->where('is_active', true)
            ->when($categoryId, fn ($q, $v) => $q->where('category_id', $v))
            ->when($brandId, fn ($q, $v) => $q->where('brand_id', $v))
            ->where(function ($q) use ($trimmed, $like, $words) {
                $q->where('name', 'like', $like)
                    ->orWhere('barcode', $trimmed)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $like))
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like));

                if (strlen($trimmed) >= 3) {
                    $q->orWhereRaw('MATCH(name, description) AGAINST(? IN BOOLEAN MODE)', [$trimmed . '*']);
                }

                foreach ($words as $word) {
                    if (strlen($word) >= 2) {
                        $wLike = '%' . str_replace(['%', '_'], ['\%', '\_'], $word) . '%';
                        $q->orWhere('name', 'like', $wLike)
                            ->orWhere('unit', 'like', $wLike);
                    }
                }
            })
            ->limit($limit)
            ->get();
    }

    /**
     * Autocomplete product names (top 8).
     */
    public function suggest(string $query, int $limit = 8): array
    {
        $trimmed = trim($query);
        if ($trimmed === '') {
            return [];
        }

        return $this->searchProducts($trimmed, [], $limit)
            ->where('is_verified', true)
            ->take($limit)
            ->map(fn (Product $p) => trim($p->name . ($p->unit ? " {$p->unit}" : '')))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Core hyperlocal search: products + nearby verified/active shops + prices + badges.
     */
    public function searchNearby(array $params): array
    {
        $q = trim($params['q']);
        $lat = (float) $params['lat'];
        $lng = (float) $params['lng'];
        $maxRadius = (float) config('nearbi.discovery.max_radius_km', 25);
        $defaultRadius = (float) config('nearbi.discovery.default_radius_km', 5);
        $radius = min($maxRadius, max(0.1, (float) ($params['radius'] ?? $defaultRadius)));
        $inStock = (bool) ($params['in_stock'] ?? true);
        $openNow = array_key_exists('open_now', $params) ? (bool) $params['open_now'] : null;
        $sort = $params['sort'] ?? 'relevance';
        $categoryId = isset($params['category_id']) ? (int) $params['category_id'] : null;
        $brandId = isset($params['brand_id']) ? (int) $params['brand_id'] : null;
        $page = max(1, (int) ($params['page'] ?? 1));
        $perPage = 15;

        $version = Cache::get('nearbi_search_version', 0);
        $cacheKey = sprintf(
            'nearbi:search:v%s:%s:%s:%s:%s:%d:%s:%s:%s:%s:%d',
            $version,
            md5(strtolower($q)),
            number_format($lat, 3, '.', ''),
            number_format($lng, 3, '.', ''),
            $radius,
            (int) $inStock,
            $openNow === null ? 'any' : (int) $openNow,
            $sort,
            $categoryId ?? 'all',
            $brandId ?? 'all',
            $page
        );

        return Cache::remember($cacheKey, 60, function () use (
            $q, $lat, $lng, $radius, $maxRadius, $inStock, $openNow, $sort, $categoryId, $brandId, $page, $perPage
        ) {
            $products = $this->searchProducts($q, [
                'category_id' => $categoryId,
                'brand_id' => $brandId,
            ]);

            if ($products->isEmpty()) {
                return [
                    'data' => [],
                    'meta' => ['current_page' => $page, 'last_page' => 1, 'per_page' => $perPage, 'total' => 0],
                    'suggestions' => $this->buildSuggestions($q, $lat, $lng, $radius, $maxRadius, $inStock, $categoryId, $brandId),
                ];
            }

            $grouped = $this->groupProductsWithNearbyShops(
                $products,
                $lat,
                $lng,
                $radius,
                $inStock,
                $openNow,
                $sort
            );

            if ($grouped->isEmpty()) {
                return [
                    'data' => [],
                    'meta' => ['current_page' => $page, 'last_page' => 1, 'per_page' => $perPage, 'total' => 0],
                    'suggestions' => $this->buildSuggestions($q, $lat, $lng, $radius, $maxRadius, $inStock, $categoryId, $brandId, $products),
                ];
            }

            $total = $grouped->count();
            $lastPage = max(1, (int) ceil($total / $perPage));
            $paged = $grouped->forPage($page, $perPage)->values()->all();

            return [
                'data' => $paged,
                'meta' => [
                    'current_page' => $page,
                    'last_page' => $lastPage,
                    'per_page' => $perPage,
                    'total' => $total,
                ],
                'suggestions' => null,
            ];
        });
    }

    /**
     * Format shops for a single product ID.
     */
    public function productShops(Product $product, float $lat, float $lng, float $radius, bool $inStock = true, ?bool $openNow = null, string $sort = 'distance'): array
    {
        $grouped = $this->groupProductsWithNearbyShops(
            collect([$product->loadMissing(['brand', 'category'])]),
            $lat,
            $lng,
            $radius,
            $inStock,
            $openNow,
            $sort
        );

        return $grouped->first() ?? [
            'product' => $this->formatProduct($product),
            'summary' => [
                'shop_count' => 0,
                'min_price' => null,
                'max_price' => null,
                'nearest_km' => null,
            ],
            'shops' => [],
        ];
    }

    /**
     * Lightweight markers for map view.
     */
    public function mapMarkers(?int $productId, ?string $q, float $lat, float $lng, float $radius, bool $inStock = true, ?bool $openNow = null): array
    {
        $productIds = [];

        if ($productId) {
            $productIds = [$productId];
        } elseif ($q) {
            $productIds = $this->searchProducts($q, [], 50)->pluck('id')->all();
        }

        if (empty($productIds)) {
            return [];
        }

        $shops = Shop::activeAndVerified()
            ->withinRadius($lat, $lng, $radius)
            ->get()
            ->keyBy('id');

        if ($shops->isEmpty()) {
            return [];
        }

        $listings = ShopListing::with('product:id,is_verified,created_by')
            ->whereIn('product_id', $productIds)
            ->whereIn('shop_id', $shops->keys()->all())
            ->where('is_active', true)
            ->when($inStock, fn ($query) => $query->where('stock_status', '!=', 'out_of_stock'))
            ->get();

        $markers = [];
        foreach ($listings as $listing) {
            $shop = $shops->get($listing->shop_id);
            if (! $shop) {
                continue;
            }

            if (! $this->isProductVisibleInShop($listing->product, $shop)) {
                continue;
            }

            if ($openNow === true && ! $shop->is_open_now) {
                continue;
            }

            // Keep the cheapest listing per shop if multiple products matched q
            $existing = $markers[$shop->id] ?? null;
            if ($existing && $existing['discounted_price'] <= $listing->discounted_price) {
                continue;
            }

            $markers[$shop->id] = [
                'shop_id' => $shop->id,
                'slug' => $shop->slug,
                'name' => $shop->name,
                'lat' => (float) $shop->latitude,
                'lng' => (float) $shop->longitude,
                'price' => (float) $listing->price,
                'discounted_price' => (float) $listing->discounted_price,
                'stock_status' => $listing->stock_status,
                'distance_km' => round((float) $shop->distance_km, 2),
                'is_open_now' => (bool) $shop->is_open_now,
            ];
        }

        return collect(array_values($markers))
            ->sortBy('distance_km')
            ->values()
            ->all();
    }

    private function groupProductsWithNearbyShops(
        Collection $products,
        float $lat,
        float $lng,
        float $radius,
        bool $inStock,
        ?bool $openNow,
        string $sort
    ): Collection {
        $shops = Shop::activeAndVerified()
            ->withinRadius($lat, $lng, $radius)
            ->get()
            ->keyBy('id');

        if ($shops->isEmpty()) {
            return collect();
        }

        $productIds = $products->pluck('id')->all();

        $listingsByProduct = ShopListing::whereIn('product_id', $productIds)
            ->whereIn('shop_id', $shops->keys()->all())
            ->where('is_active', true)
            ->when($inStock, fn ($q) => $q->where('stock_status', '!=', 'out_of_stock'))
            ->get()
            ->groupBy('product_id');

        $results = collect();

        foreach ($products as $product) {
            $productListings = $listingsByProduct->get($product->id, collect());
            if ($productListings->isEmpty()) {
                continue;
            }

            $shopEntries = collect();
            foreach ($productListings as $listing) {
                $shop = $shops->get($listing->shop_id);
                if (! $shop || ! $this->isProductVisibleInShop($product, $shop)) {
                    continue;
                }

                if ($openNow === true && ! $shop->is_open_now) {
                    continue;
                }

                $shopEntries->push([
                    'shop_id' => $shop->id,
                    'slug' => $shop->slug,
                    'name' => $shop->name,
                    'address' => $shop->address,
                    'phone' => $shop->phone,
                    'location' => [
                        'lat' => (float) $shop->latitude,
                        'lng' => (float) $shop->longitude,
                    ],
                    'distance_km' => round((float) $shop->distance_km, 2),
                    'is_open_now' => (bool) $shop->is_open_now,
                    'price' => (float) $listing->price,
                    'discounted_price' => (float) $listing->discounted_price,
                    'discount_label' => $listing->discount_label,
                    'stock_status' => $listing->stock_status,
                    'last_confirmed_at' => $listing->last_confirmed_at?->toIso8601String(),
                    'directions_url' => $shop->directions_url,
                    'map_url' => $shop->map_url,
                    'badges' => [],
                    'can_order' => (bool) $shop->supports_ordering,
                ]);
            }

            if ($shopEntries->isEmpty()) {
                continue;
            }

            $minDistance = $shopEntries->min('distance_km');
            $minPrice = $shopEntries->min('discounted_price');
            $maxPrice = $shopEntries->max('discounted_price');

            // Assign badges
            $shopEntries = $shopEntries->map(function (array $entry) use ($minDistance, $minPrice) {
                $badges = [];
                if ($entry['distance_km'] === $minDistance) {
                    $badges[] = 'nearest';
                }
                if ($entry['discounted_price'] === $minPrice) {
                    $badges[] = 'cheapest';
                }
                if ($entry['is_open_now']) {
                    $badges[] = 'open_now';
                }
                $entry['badges'] = $badges;

                return $entry;
            });

            // Sort shops inside each product
            $sortedShops = match ($sort) {
                'price' => $shopEntries->sortBy([['discounted_price', 'asc'], ['distance_km', 'asc']]),
                'distance', 'relevance' => $shopEntries->sortBy([['distance_km', 'asc'], ['discounted_price', 'asc']]),
                default => $shopEntries->sortBy('distance_km'),
            };

            $results->push([
                'product' => $this->formatProduct($product),
                'summary' => [
                    'shop_count' => $sortedShops->count(),
                    'min_price' => $minPrice,
                    'max_price' => $maxPrice,
                    'nearest_km' => $minDistance,
                ],
                'shops' => $sortedShops->values()->all(),
            ]);
        }

        if ($sort === 'distance') {
            $results = $results->sortBy('summary.nearest_km')->values();
        } elseif ($sort === 'price') {
            $results = $results->sortBy('summary.min_price')->values();
        }

        return $results;
    }

    private function buildSuggestions(
        string $q,
        float $lat,
        float $lng,
        float $radius,
        float $maxRadius,
        bool $inStock,
        ?int $categoryId,
        ?int $brandId,
        ?Collection $matchedProducts = null
    ): array {
        $expandedRadiusKm = null;
        $expandedResults = [];

        if ($matchedProducts && $matchedProducts->isNotEmpty() && $radius < $maxRadius) {
            foreach ([10, 15, $maxRadius] as $candidateRadius) {
                if ($candidateRadius <= $radius) {
                    continue;
                }
                $expanded = $this->groupProductsWithNearbyShops(
                    $matchedProducts,
                    $lat,
                    $lng,
                    (float) $candidateRadius,
                    $inStock,
                    null,
                    'distance'
                );
                if ($expanded->isNotEmpty()) {
                    $expandedRadiusKm = (float) $candidateRadius;
                    $expandedResults = $expanded->take(5)->values()->all();
                    break;
                }
            }
        }

        // Similar products by category or fallback words
        $similarProducts = Product::with(['brand', 'category'])
            ->where('is_active', true)
            ->where('is_verified', true)
            ->when($categoryId, fn ($query, $v) => $query->where('category_id', $v))
            ->when($brandId, fn ($query, $v) => $query->where('brand_id', $v))
            ->when($matchedProducts && $matchedProducts->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $matchedProducts->pluck('id')->all()))
            ->limit(5)
            ->get()
            ->map(fn (Product $p) => $this->formatProduct($p))
            ->values()
            ->all();

        return [
            'message' => $expandedRadiusKm
                ? "No shops found within {$radius} km. Found results within {$expandedRadiusKm} km."
                : 'No shops found matching your search nearby.',
            'expanded_radius_km' => $expandedRadiusKm,
            'expanded_results' => $expandedResults,
            'similar_products' => $similarProducts,
        ];
    }

    private function isProductVisibleInShop(?Product $product, Shop $shop): bool
    {
        if (! $product) {
            return false;
        }

        if ($product->is_verified) {
            return true;
        }

        return (int) $product->created_by === (int) $shop->user_id;
    }

    private function formatProduct(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'unit' => $product->unit,
            'brand' => $product->brand?->name,
            'category' => $product->category?->name,
            'image' => $product->images[0] ?? null,
        ];
    }
}
