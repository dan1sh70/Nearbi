<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Jobs\SyncProductToSearch;
use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShopListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    use ApiResponse;
    public function index(Request $request): View
    {
        $products = Product::with(['category', 'brand'])
            ->when($request->query('verified') === '0', fn ($q) => $q->where('is_verified', false))
            ->when($request->query('verified') === '1', fn ($q) => $q->where('is_verified', true))
            ->when($request->query('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $allProducts = Product::orderBy('name')->get(['id', 'name', 'unit']);

        return view('admin.products.index', compact('products', 'categories', 'brands', 'allProducts'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:200'],
            'unit' => ['nullable', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
        ]);

        $baseSlug = Str::slug($data['name'] . ' ' . ($data['unit'] ?? ''));
        $slug = $baseSlug ?: Str::random(8);
        $i = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$i}";
            $i++;
        }

        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $data['category_id'],
            'brand_id' => $data['brand_id'] ?? null,
            'name' => $data['name'],
            'unit' => $data['unit'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'description' => $data['description'] ?? null,
            'images' => ! empty($data['image_url']) ? [$data['image_url']] : [],
            'slug' => $slug,
            'is_active' => true,
            'is_verified' => true,
            'created_by' => $request->user()->id,
        ]));

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($product->id);

        return $this->successResponse($request, __('messages.admin.product_created', ['name' => $product->name]), [
            'product' => $product->load(['category:id,name', 'brand:id,name']),
        ], 201);
    }

    public function update(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:200'],
            'unit' => ['nullable', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode,' . $product->id],
            'image_url' => ['nullable', 'string', 'max:500'],
        ]);

        $updates = [
            'category_id' => $data['category_id'],
            'brand_id' => $data['brand_id'] ?? null,
            'name' => $data['name'],
            'unit' => $data['unit'] ?? null,
            'barcode' => $data['barcode'] ?? null,
        ];
        if (array_key_exists('image_url', $data) && ! empty($data['image_url'])) {
            $updates['images'] = [$data['image_url']];
        }

        Product::withoutSyncingToSearch(fn () => $product->update($updates));
        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($product->id);

        return $this->successResponse($request, __('messages.admin.product_updated', ['name' => $product->name]), [
            'product' => $product->fresh()->load(['category:id,name', 'brand:id,name']),
        ]);
    }

    public function verify(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        Product::withoutSyncingToSearch(fn () => $product->update(['is_verified' => true]));
        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($product->id);

        return $this->successResponse($request, __('messages.admin.product_verified', ['name' => $product->name]), [
            'id' => $product->id,
            'is_verified' => true,
        ]);
    }

    public function merge(Request $request, Product $source): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'target_product_id' => ['required', 'integer', 'exists:products,id', 'different:' . $source->id],
        ]);

        $target = Product::findOrFail($data['target_product_id']);

        DB::transaction(function () use ($source, $target) {
            foreach (ShopListing::where('product_id', $source->id)->get() as $listing) {
                $exists = ShopListing::where('shop_id', $listing->shop_id)
                    ->where('product_id', $target->id)
                    ->exists();

                if ($exists) {
                    $listing->delete();
                } else {
                    $listing->update(['product_id' => $target->id]);
                }
            }

            OrderItem::where('product_id', $source->id)->update(['product_id' => $target->id]);
            CartItem::where('product_id', $source->id)->update(['product_id' => $target->id]);
            Product::withoutSyncingToSearch(fn () => $source->delete());
        });

        $sourceId = $source->id;
        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($target->id);

        return $this->successResponse($request, __('messages.admin.product_merged'), [
            'removed_id' => $sourceId,
            'target_id' => $target->id,
        ]);
    }

    public function destroy(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $id = $product->id;
        $name = $product->name;
        Product::withoutSyncingToSearch(fn () => $product->delete());
        Cache::increment('nearbi_search_version');

        return $this->successResponse($request, __('messages.admin.product_deleted', ['name' => $name]), ['id' => $id]);
    }
}
