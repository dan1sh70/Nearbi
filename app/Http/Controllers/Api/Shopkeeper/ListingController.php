<?php

namespace App\Http\Controllers\Api\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Http\Requests\Listing\StoreListingRequest;
use App\Http\Requests\Listing\UpdateListingRequest;
use App\Http\Resources\ShopListingResource;
use App\Jobs\SyncProductToSearch;
use App\Models\ShopListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class ListingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $shop = $request->user()->shop;

        $listings = $shop->listings()
            ->with(['product.brand', 'product.category'])
            ->when($request->query('stock_status'), fn ($q, $status) => $q->where('stock_status', $status))
            ->when($request->query('q'), function ($q, $term) {
                $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%"));
            })
            ->latest('updated_at')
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

    public function store(StoreListingRequest $request): JsonResponse
    {
        $shop = $request->user()->shop;
        $data = $request->validated();

        if ($shop->listings()->where('product_id', $data['product_id'])->exists()) {
            return response()->json([
                'message' => 'This product is already listed in your shop.',
                'errors' => ['product_id' => ['Duplicate product listing for this shop.']],
            ], 422);
        }

        $stockQty = (int) $data['stock_quantity'];
        $stockStatus = $data['stock_status'] ?? ($stockQty > 0 ? 'in_stock' : 'out_of_stock');

        $listing = $shop->listings()->create([
            'product_id' => $data['product_id'],
            'price' => $data['price'],
            'discount_type' => $data['discount_type'] ?? 'none',
            'discount_value' => $data['discount_value'] ?? 0,
            'stock_quantity' => $stockQty,
            'stock_status' => $stockStatus,
            'is_active' => $data['is_active'] ?? true,
            'notes' => $data['notes'] ?? null,
            'last_confirmed_at' => now(),
        ]);

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($listing->product_id);

        return response()->json([
            'message' => 'Listing created.',
            'listing' => new ShopListingResource($listing->load(['product.brand', 'product.category'])),
        ], 201);
    }

    public function show(ShopListing $listing): JsonResponse
    {
        Gate::authorize('view', $listing);

        return response()->json([
            'listing' => new ShopListingResource($listing->load(['product.brand', 'product.category'])),
        ]);
    }

    public function update(UpdateListingRequest $request, ShopListing $listing): JsonResponse
    {
        Gate::authorize('update', $listing);

        $data = $request->validated();
        if (array_key_exists('stock_quantity', $data) && ! array_key_exists('stock_status', $data)) {
            $data['stock_status'] = $data['stock_quantity'] > 0 ? 'in_stock' : 'out_of_stock';
        }

        $listing->update($data);

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($listing->product_id);

        return response()->json([
            'message' => 'Listing updated.',
            'listing' => new ShopListingResource($listing->fresh()->load(['product.brand', 'product.category'])),
        ]);
    }

    public function destroy(ShopListing $listing): JsonResponse
    {
        Gate::authorize('delete', $listing);

        $productId = $listing->product_id;
        $listing->delete();

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($productId);

        return response()->json([
            'message' => 'Listing deleted.',
        ]);
    }

    public function toggle(ShopListing $listing): JsonResponse
    {
        Gate::authorize('update', $listing);

        $listing->update(['is_active' => ! $listing->is_active]);

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($listing->product_id);

        return response()->json([
            'message' => 'Listing status toggled.',
            'listing' => new ShopListingResource($listing->fresh()),
        ]);
    }

    public function confirmStock(Request $request, ShopListing $listing): JsonResponse
    {
        Gate::authorize('update', $listing);

        $updates = ['last_confirmed_at' => now()];
        if ($request->filled('stock_status')) {
            $request->validate(['stock_status' => ['in:in_stock,out_of_stock,limited']]);
            $updates['stock_status'] = $request->input('stock_status');
        }

        $listing->update($updates);

        Cache::increment('nearbi_search_version');

        return response()->json([
            'message' => 'Stock confirmed.',
            'listing' => new ShopListingResource($listing->fresh()),
        ]);
    }
}
