<?php

namespace App\Http\Controllers\Api\Shared;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ShopListingResource;
use App\Http\Resources\ShopResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscoveryController extends Controller
{
    public function __construct(private SearchService $searchService) {}

    public function showProduct(Product $product): JsonResponse
    {
        if (! $product->is_active) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        return response()->json([
            'product' => new ProductResource($product->load(['brand', 'category'])),
        ]);
    }

    public function productShops(Request $request, Product $product): JsonResponse
    {
        $maxRadius = (float) config('nearbi.discovery.max_radius_km', 25);
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['sometimes', 'numeric', 'min:0.1', "max:{$maxRadius}"],
            'in_stock' => ['sometimes', 'boolean'],
            'open_now' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'string', 'in:distance,price,relevance'],
        ]);

        $radius = (float) ($validated['radius'] ?? config('nearbi.discovery.default_radius_km', 5));

        $result = $this->searchService->productShops(
            $product,
            (float) $validated['lat'],
            (float) $validated['lng'],
            $radius,
            (bool) ($validated['in_stock'] ?? true),
            array_key_exists('open_now', $validated) ? (bool) $validated['open_now'] : null,
            $validated['sort'] ?? 'distance'
        );

        return response()->json($result);
    }

    public function nearbyShops(Request $request): JsonResponse
    {
        $maxRadius = (float) config('nearbi.discovery.max_radius_km', 25);
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['sometimes', 'numeric', 'min:0.1', "max:{$maxRadius}"],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'open_now' => ['sometimes', 'boolean'],
        ]);

        $radius = (float) ($validated['radius'] ?? config('nearbi.discovery.default_radius_km', 5));

        $shops = Shop::activeAndVerified()
            ->withinRadius((float) $validated['lat'], (float) $validated['lng'], $radius)
            ->when($validated['category_id'] ?? null, function ($query, $categoryId) {
                $query->whereHas('listings', function ($q) use ($categoryId) {
                    $q->where('is_active', true)
                        ->whereHas('product', fn ($p) => $p->where('category_id', $categoryId));
                });
            })
            ->orderBy('distance_km')
            ->get();

        if (! empty($validated['open_now'])) {
            $shops = $shops->filter(fn (Shop $shop) => $shop->is_open_now)->values();
        }

        return response()->json([
            'data' => ShopResource::collection($shops),
        ]);
    }

    public function showShop(Shop $shop): JsonResponse
    {
        if (! $shop->is_active || ! $shop->is_verified) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        return response()->json([
            'shop' => new ShopResource($shop),
        ]);
    }

    public function shopListings(Request $request, Shop $shop): JsonResponse
    {
        if (! $shop->is_active || ! $shop->is_verified) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        $listings = $shop->listings()
            ->with(['product.brand', 'product.category'])
            ->where('is_active', true)
            ->whereHas('product', function ($q) use ($shop) {
                $q->where('is_active', true)
                    ->where(function ($sub) use ($shop) {
                        $sub->where('is_verified', true)
                            ->orWhere('created_by', $shop->user_id);
                    });
            })
            ->when($request->query('category_id'), function ($q, $catId) {
                $q->whereHas('product', fn ($p) => $p->where('category_id', $catId));
            })
            ->when($request->query('q'), function ($q, $term) {
                $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%"));
            })
            ->paginate(20);

        return response()->json([
            'data' => ShopListingResource::collection($listings->items()),
            'meta' => [
                'current_page' => $listings->currentPage(),
                'last_page' => $listings->lastPage(),
                'per_page' => $listings->perPage(),
                'total' => $listings->total(),
            ],
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = Category::with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'data' => $categories,
        ]);
    }

    public function brands(): JsonResponse
    {
        $brands = Brand::where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $brands,
        ]);
    }
}
