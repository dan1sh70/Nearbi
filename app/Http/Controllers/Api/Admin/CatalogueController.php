<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Jobs\SyncProductToSearch;
use App\Models\CartItem;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShopListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogueController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = Product::with(['brand', 'category'])
            ->when($request->has('is_verified'), fn ($q) => $q->where('is_verified', (bool) $request->query('is_verified')))
            ->when($request->query('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => ProductResource::collection($products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:200'],
            'unit' => ['nullable', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode'],
            'description' => ['nullable', 'string'],
            'images' => ['nullable', 'array'],
            'tags' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'is_verified' => ['sometimes', 'boolean'],
        ]);

        $baseSlug = Str::slug($data['name'] . ' ' . ($data['unit'] ?? ''));
        $slug = $baseSlug ?: Str::random(8);
        $counter = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            ...$data,
            'slug' => $slug,
            'is_active' => $data['is_active'] ?? true,
            'is_verified' => $data['is_verified'] ?? true,
            'created_by' => $request->user()->id,
        ]));

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($product->id);

        return response()->json([
            'message' => 'Product created.',
            'product' => new ProductResource($product->load(['brand', 'category'])),
        ], 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json([
            'product' => new ProductResource($product->load(['brand', 'category'])),
        ]);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'brand_id' => ['sometimes', 'nullable', 'integer', 'exists:brands,id'],
            'name' => ['sometimes', 'string', 'max:200'],
            'unit' => ['sometimes', 'nullable', 'string', 'max:50'],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:100', 'unique:products,barcode,' . $product->id],
            'description' => ['sometimes', 'nullable', 'string'],
            'images' => ['sometimes', 'nullable', 'array'],
            'tags' => ['sometimes', 'nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'is_verified' => ['sometimes', 'boolean'],
        ]);

        Product::withoutSyncingToSearch(fn () => $product->update($data));

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($product->id);

        return response()->json([
            'message' => 'Product updated.',
            'product' => new ProductResource($product->fresh()->load(['brand', 'category'])),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        Product::withoutSyncingToSearch(fn () => $product->delete());
        Cache::increment('nearbi_search_version');

        return response()->json(['message' => 'Product deleted.']);
    }

    public function verify(Product $product): JsonResponse
    {
        Product::withoutSyncingToSearch(fn () => $product->update(['is_verified' => true]));
        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($product->id);

        return response()->json([
            'message' => 'Product verified.',
            'product' => new ProductResource($product->fresh()->load(['brand', 'category'])),
        ]);
    }

    public function merge(Request $request, Product $source): JsonResponse
    {
        $data = $request->validate([
            'target_product_id' => ['required', 'integer', 'exists:products,id', 'different:' . $source->id],
        ]);

        $targetId = (int) $data['target_product_id'];
        if ($targetId === $source->id) {
            return response()->json(['message' => 'Source and target products must differ.'], 422);
        }

        $target = Product::findOrFail($targetId);

        DB::transaction(function () use ($source, $target) {
            $sourceListings = ShopListing::where('product_id', $source->id)->get();

            foreach ($sourceListings as $listing) {
                $existsInTarget = ShopListing::where('shop_id', $listing->shop_id)
                    ->where('product_id', $target->id)
                    ->exists();

                if ($existsInTarget) {
                    $listing->delete();
                } else {
                    $listing->update(['product_id' => $target->id]);
                }
            }

            OrderItem::where('product_id', $source->id)->update(['product_id' => $target->id]);
            CartItem::where('product_id', $source->id)->update(['product_id' => $target->id]);

            Product::withoutSyncingToSearch(fn () => $source->delete());
        });

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($target->id);

        return response()->json([
            'message' => 'Products merged successfully.',
            'product' => new ProductResource($target->fresh()->load(['brand', 'category'])),
        ]);
    }
}
