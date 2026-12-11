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
use App\Notifications\StoreVisitedNotification;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CustomerWebController extends Controller
{
    private function activeLocation(Request $request): array
    {
        $saved = $request->session()->get('nearbi_location', []);

        return [
            'lat' => $request->filled('lat')
                ? (float) $request->input('lat')
                : (float) ($saved['lat'] ?? config('nearbi.seed.center_lat', 12.9716)),
            'lng' => $request->filled('lng')
                ? (float) $request->input('lng')
                : (float) ($saved['lng'] ?? config('nearbi.seed.center_lng', 77.5946)),
            'label' => $request->filled('label')
                ? trim((string) $request->input('label'))
                : (string) ($saved['label'] ?? 'Bengaluru'),
            'radius' => $request->filled('radius')
                ? (float) $request->input('radius')
                : (float) ($saved['radius'] ?? config('nearbi.discovery.default_radius_km', 5)),
        ];
    }

    public function setLocation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'label' => ['nullable', 'string', 'max:80'],
            'radius' => ['required', 'numeric', 'min:1', 'max:200'],
        ]);

        $location = [
            'lat' => (float) $validated['lat'],
            'lng' => (float) $validated['lng'],
            'label' => trim((string) ($validated['label'] ?? '')) ?: 'Custom Location',
            'radius' => (float) $validated['radius'],
        ];

        $request->session()->put('nearbi_location', $location);

        return response()->json(['data' => $location]);
    }

    public function home(Request $request): View
    {
        $loc = $this->activeLocation($request);
        $categories = Category::with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $banners = Banner::where('is_active', true)->orderBy('sort_order')->get();
        $today = now()->toDateString();
        $locLabel = $loc['label'] ?? '';
        $adScope = fn (string $placement) => Ad::where('is_active', true)
            ->where('placement', $placement)
            ->where(fn ($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today))
            ->where(function ($q) use ($locLabel) {
                $q->whereNull('target_location')
                    ->orWhere('target_location', '')
                    ->orWhere('target_location', 'All Locations');
                if ($locLabel !== '') {
                    $q->orWhere('target_location', 'like', "%{$locLabel}%");
                }
            })
            ->orderBy('sort_order')
            ->latest('id')
            ->first();

        $rightAd = $adScope('right');
        $leftAd = $adScope('left');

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
            ->withinRadius($loc['lat'], $loc['lng'], $loc['radius'])
            ->withCount(['listings' => fn ($q) => $q->where('is_active', true)])
            ->limit(6)
            ->get();

        if ($shops->isEmpty()) {
            $shops = Shop::activeAndVerified()
                ->withCount(['listings' => fn ($q) => $q->where('is_active', true)])
                ->limit(6)
                ->get();
        }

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

        return view('home', compact('categories', 'banners', 'rightAd', 'leftAd', 'deals', 'products', 'shops', 'categorySections', 'loc'));
    }

    public function search(Request $request): View
    {
        $loc = $this->activeLocation($request);

        return view('search', compact('loc'));
    }

    public function categories(Request $request): View
    {
        $loc = $this->activeLocation($request);

        $version = Cache::get('nearbi_search_version', 1);
        $categories = Cache::remember("nearbi_categories_directory_{$version}", 300, function () {
            return Category::with([
                'children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name'),
            ])
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(function (Category $cat) {
                    $catIds = $cat->children->pluck('id')->push($cat->id)->all();

                    $baseQuery = Product::with(['brand', 'category'])
                        ->whereIn('category_id', $catIds)
                        ->where('is_active', true)
                        ->where('is_verified', true)
                        ->whereHas('listings', fn ($q) => $q->where('is_active', true)->where('stock_status', '!=', 'out_of_stock'));

                    $cat->products_count = (clone $baseQuery)->count();
                    $cat->preview_products = (clone $baseQuery)
                        ->withCount(['listings' => fn ($q) => $q->where('is_active', true)->where('stock_status', '!=', 'out_of_stock')])
                        ->withMin(['listings' => fn ($q) => $q->where('is_active', true)->where('stock_status', '!=', 'out_of_stock')], 'discounted_price')
                        ->orderByDesc('listings_count')
                        ->limit(4)
                        ->get();

                    return $cat;
                });
        });

        return view('categories', compact('categories', 'loc'));
    }

    public function product(Request $request, Product $product, SearchService $searchService): View
    {
        if (! $product->is_active) {
            abort(404);
        }

        $product->increment('views_count');
        $product->load(['brand', 'category']);
        $loc = $this->activeLocation($request);
        $lat = $loc['lat'];
        $lng = $loc['lng'];
        $radius = $loc['radius'];

        $data = $searchService->productShops($product, $lat, $lng, $radius, false, null, 'price');
        $shopEntries = collect($data['shops'] ?? []);
        $bestShop = $shopEntries->where('stock_status', '!=', 'out_of_stock')->first() ?? $shopEntries->first();
        $minPrice = $shopEntries->min('discounted_price') ?? 0;
        $maxPrice = $shopEntries->max('discounted_price') ?? 0;

        return view('product-detail', compact('product', 'shopEntries', 'bestShop', 'minPrice', 'maxPrice', 'loc'));
    }

    public function shop(Request $request, Shop $shop): View
    {
        if (! $shop->is_active || ! $shop->is_verified) {
            abort(404);
        }

        $viewSessionKey = "viewed_shop_{$shop->id}";
        $lastViewedAt = (int) $request->session()->get($viewSessionKey, 0);
        if (now()->timestamp - $lastViewedAt >= 1800) {
            $shop->increment('views_count');
            $request->session()->put($viewSessionKey, now()->timestamp);
            if ($shop->user && $request->user()?->id !== $shop->user_id) {
                $visitorName = $request->user()?->name ?: 'A nearby shopper';
                $locationLabel = $this->activeLocation($request)['label'] ?? $shop->city;
                $shop->user->notify(new StoreVisitedNotification($shop, $visitorName, $locationLabel));
            }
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

    public function visitAd(Ad $ad): RedirectResponse
    {
        $ad->increment('clicks');

        return redirect($ad->target_url ?: '/');
    }
}
