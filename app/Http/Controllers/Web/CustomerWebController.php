<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\ShopRating;
use App\Services\SearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerWebController extends Controller
{
    public function home(): View
    {
        $categories = Category::with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $banners = Banner::where('is_active', true)->orderBy('sort_order')->get();
        $rightAd = Ad::where('is_active', true)->where('placement', 'right')->orderBy('sort_order')->first();
        $leftAd = Ad::where('is_active', true)->where('placement', 'left')->orderBy('sort_order')->first();

        $deals = ShopListing::with(['product.brand', 'shop'])
            ->where('is_active', true)
            ->where('stock_status', '!=', 'out_of_stock')
            ->whereHas('shop', fn ($q) => $q->activeAndVerified())
            ->whereHas('product', fn ($q) => $q->where('is_active', true)->where('is_verified', true))
            ->orderByDesc('discount_value')
            ->limit(4)
            ->get();

        $products = Product::with(['brand', 'category'])
            ->where('is_active', true)
            ->where('is_verified', true)
            ->whereHas('listings', fn ($q) => $q->where('is_active', true)->where('stock_status', '!=', 'out_of_stock'))
            ->withCount(['listings' => fn ($q) => $q->where('is_active', true)->where('stock_status', '!=', 'out_of_stock')])
            ->withMin(['listings' => fn ($q) => $q->where('is_active', true)->where('stock_status', '!=', 'out_of_stock')], 'discounted_price')
            ->orderByDesc('listings_count')
            ->limit(8)
            ->get();

        $shops = Shop::activeAndVerified()
            ->withCount(['listings' => fn ($q) => $q->where('is_active', true)])
            ->limit(6)
            ->get();

        $categorySections = $categories->map(function (Category $cat) {
            $catIds = $cat->children->pluck('id')->push($cat->id)->all();
            $catProducts = Product::with(['brand', 'category'])
                ->whereIn('category_id', $catIds)
                ->where('is_active', true)
                ->where('is_verified', true)
                ->whereHas('listings', fn ($q) => $q->where('is_active', true)->where('stock_status', '!=', 'out_of_stock'))
                ->withCount(['listings' => fn ($q) => $q->where('is_active', true)->where('stock_status', '!=', 'out_of_stock')])
                ->withMin(['listings' => fn ($q) => $q->where('is_active', true)->where('stock_status', '!=', 'out_of_stock')], 'discounted_price')
                ->limit(4)
                ->get();

            return [
                'category' => $cat,
                'products' => $catProducts,
            ];
        })->filter(fn (array $section) => $section['products']->isNotEmpty())->values();

        return view('home', compact('categories', 'banners', 'rightAd', 'leftAd', 'deals', 'products', 'shops', 'categorySections'));
    }

    public function search(): View
    {
        return view('search');
    }

    public function product(Product $product, SearchService $searchService): View
    {
        if (! $product->is_active) {
            abort(404);
        }

        $product->load(['brand', 'category']);
        $lat = (float) config('nearbi.seed.center_lat', 12.9716);
        $lng = (float) config('nearbi.seed.center_lng', 77.5946);
        $radius = (float) config('nearbi.discovery.max_radius_km', 25);

        $data = $searchService->productShops($product, $lat, $lng, $radius, false, null, 'price');
        $shopEntries = collect($data['shops'] ?? []);
        $bestShop = $shopEntries->where('stock_status', '!=', 'out_of_stock')->first() ?? $shopEntries->first();
        $minPrice = $shopEntries->min('discounted_price') ?? 0;
        $maxPrice = $shopEntries->max('discounted_price') ?? 0;

        return view('product-detail', compact('product', 'shopEntries', 'bestShop', 'minPrice', 'maxPrice'));
    }

    public function shop(Request $request, Shop $shop): View
    {
        if (! $shop->is_active || ! $shop->is_verified) {
            abort(404);
        }

        $shop->loadCount('ratings')->loadAvg('ratings', 'rating');
        $rawBreakdown = $shop->ratings()
            ->selectRaw('rating, count(*) as aggregate')
            ->groupBy('rating')
            ->pluck('aggregate', 'rating');
        $ratingBreakdown = collect([5, 4, 3, 2, 1])->mapWithKeys(
            fn (int $star) => [$star => (int) ($rawBreakdown[$star] ?? 0)]
        );
        $ratings = $shop->ratings()->latest()->take(12)->get();

        $search = $request->string('q')->trim()->toString();
        $listings = $shop->listings()
            ->with('product.brand')
            ->where('is_active', true)
            ->whereHas('product', function ($q) use ($search) {
                $q->where('is_active', true)->where('is_verified', true);
                if ($search !== '') {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$search}%"));
                    });
                }
            })
            ->paginate(12)
            ->withQueryString();

        return view('shop-detail', compact('shop', 'listings', 'ratings', 'ratingBreakdown', 'search'));
    }

    public function rateShop(Request $request, Shop $shop): RedirectResponse
    {
        if (! $shop->is_active || ! $shop->is_verified) {
            abort(404);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'reviewer_name' => ['nullable', 'string', 'max:80'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        ShopRating::create([
            'shop_id' => $shop->id,
            'user_id' => $request->user()?->id,
            'reviewer_name' => trim((string) ($validated['reviewer_name'] ?? '')) ?: ($request->user()?->name ?? 'Verified Customer'),
            'rating' => (int) $validated['rating'],
            'comment' => trim((string) ($validated['comment'] ?? '')) ?: null,
        ]);

        return redirect()
            ->route('web.shop', $shop)
            ->with('rating_success', 'Thank you! Your shop rating has been submitted.');
    }

    public function orders(): View
    {
        return view('my-orders');
    }

    public function profile(): View
    {
        return view('profile');
    }
}
