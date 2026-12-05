<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncProductToSearch;
use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShopListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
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

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:200'],
            'unit' => ['nullable', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode'],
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
            ...$data,
            'slug' => $slug,
            'is_active' => true,
            'is_verified' => true,
            'created_by' => $request->user()->id,
        ]));

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($product->id);

        return back()->with('success', "Product \"{$product->name}\" added.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:200'],
            'unit' => ['nullable', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode,' . $product->id],
        ]);

        Product::withoutSyncingToSearch(fn () => $product->update($data));
        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($product->id);

        return back()->with('success', "Product \"{$product->name}\" updated.");
    }

    public function verify(Product $product): RedirectResponse
    {
        Product::withoutSyncingToSearch(fn () => $product->update(['is_verified' => true]));
        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($product->id);

        return back()->with('success', "Product \"{$product->name}\" verified.");
    }

    public function merge(Request $request, Product $source): RedirectResponse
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

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch($target->id);

        return back()->with('success', "Merged duplicate into \"{$target->name}\".");
    }

    public function destroy(Product $product): RedirectResponse
    {
        Product::withoutSyncingToSearch(fn () => $product->delete());
        Cache::increment('nearbi_search_version');

        return back()->with('success', 'Product deleted.');
    }
}
