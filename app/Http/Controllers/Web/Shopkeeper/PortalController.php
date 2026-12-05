<?php

namespace App\Http\Controllers\Web\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Jobs\SyncProductToSearch;
use App\Models\Ad;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\User;
use App\Services\BarcodeLookupService;
use App\Services\OrderService;
use App\Services\UploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isShopkeeper()) {
            return redirect()->route('shopkeeper.dashboard');
        }

        return view('shopkeeper.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
        }

        $user = Auth::user();
        if (! $user->isShopkeeper() || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Shopkeeper account required.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('shopkeeper.dashboard'));
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isShopkeeper()) {
            return redirect()->route('shopkeeper.dashboard');
        }

        return view('shopkeeper.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'shop_name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => 'shopkeeper',
            'is_active' => true,
        ]);

        Shop::create([
            'user_id' => $user->id,
            'name' => $data['shop_name'],
            'slug' => Str::slug($data['shop_name']) . '-' . Str::lower(Str::random(4)),
            'phone' => $data['phone'],
            'address' => $data['address'],
            'city' => $data['city'],
            'latitude' => (float) ($data['latitude'] ?? config('nearbi.seed.center_lat', 12.9716)),
            'longitude' => (float) ($data['longitude'] ?? config('nearbi.seed.center_lng', 77.5946)),
            'is_verified' => false,
            'is_active' => true,
            'verification_status' => 'pending',
            'supports_ordering' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('shopkeeper.dashboard')
            ->with('status', 'Seller account created! Your shop is pending admin verification.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('shopkeeper.login');
    }

    public function dashboard(Request $request): View
    {
        $shop = $request->user()->shop;
        $ordersQuery = $shop ? $shop->orders() : null;

        $productViews = $shop
            ? (int) Product::whereHas('listings', fn ($q) => $q->where('shop_id', $shop->id)->where('is_active', true))->sum('views_count')
            : 0;
        $storeViews = $shop ? (int) $shop->views_count : 0;

        $stats = [
            'listings_count' => $shop ? $shop->listings()->count() : 0,
            'low_stock_count' => $shop ? $shop->listings()->where('stock_quantity', '<=', 3)->count() : 0,
            'store_views' => $storeViews,
            'product_views' => $productViews,
            'total_views' => $storeViews + $productViews,
            'ratings_count' => $shop ? $shop->ratings()->count() : 0,
            'avg_rating' => $shop ? round((float) $shop->ratings()->avg('rating'), 1) : 0.0,
            'pending_orders' => $ordersQuery ? (clone $ordersQuery)->where('status', 'pending')->count() : 0,
            'completed_orders' => $ordersQuery ? (clone $ordersQuery)->where('status', 'completed')->count() : 0,
            'cancelled_orders' => $ordersQuery ? (clone $ordersQuery)->whereIn('status', ['cancelled', 'rejected'])->count() : 0,
            'total_orders' => $ordersQuery ? (clone $ordersQuery)->count() : 0,
            'total_revenue' => $ordersQuery ? (float) (clone $ordersQuery)->whereNotIn('status', ['cancelled', 'rejected'])->sum('total_amount') : 0.0,
        ];

        $recentOrders = $shop
            ? $shop->orders()->with(['items.product', 'customer'])->latest()->limit(6)->get()
            : collect();

        $topListings = $shop
            ? $shop->listings()
                ->with('product')
                ->where('shop_listings.is_active', true)
                ->join('products', 'products.id', '=', 'shop_listings.product_id')
                ->orderByDesc('products.views_count')
                ->select('shop_listings.*')
                ->limit(6)
                ->get()
            : collect();

        $chartSeries = [
            '1d' => [
                'labels' => ['8am', '10am', '12pm', '2pm', '4pm', '6pm', 'Now'],
                'store' => [
                    max(0, (int) round($storeViews * 0.08)),
                    max(0, (int) round($storeViews * 0.12)),
                    max(0, (int) round($storeViews * 0.16)),
                    max(0, (int) round($storeViews * 0.14)),
                    max(0, (int) round($storeViews * 0.18)),
                    max(0, (int) round($storeViews * 0.15)),
                    max(0, (int) round($storeViews * 0.17)),
                ],
                'product' => [
                    max(0, (int) round($productViews * 0.07)),
                    max(0, (int) round($productViews * 0.13)),
                    max(0, (int) round($productViews * 0.15)),
                    max(0, (int) round($productViews * 0.12)),
                    max(0, (int) round($productViews * 0.19)),
                    max(0, (int) round($productViews * 0.16)),
                    max(0, (int) round($productViews * 0.18)),
                ],
            ],
            '7d' => [
                'labels' => collect(range(6, 0))->map(fn (int $d) => $d === 0 ? 'Today' : now()->subDays($d)->format('D'))->all(),
                'store' => [
                    max(0, (int) round($storeViews * 0.10)),
                    max(0, (int) round($storeViews * 0.14)),
                    max(0, (int) round($storeViews * 0.12)),
                    max(0, (int) round($storeViews * 0.18)),
                    max(0, (int) round($storeViews * 0.13)),
                    max(0, (int) round($storeViews * 0.16)),
                    max(0, (int) round($storeViews * 0.17)),
                ],
                'product' => [
                    max(0, (int) round($productViews * 0.11)),
                    max(0, (int) round($productViews * 0.13)),
                    max(0, (int) round($productViews * 0.15)),
                    max(0, (int) round($productViews * 0.12)),
                    max(0, (int) round($productViews * 0.17)),
                    max(0, (int) round($productViews * 0.14)),
                    max(0, (int) round($productViews * 0.18)),
                ],
            ],
            '30d' => [
                'labels' => ['Wk 1', 'Wk 2', 'Wk 3', 'Wk 4', 'Now'],
                'store' => [
                    max(0, (int) round($storeViews * 0.18)),
                    max(0, (int) round($storeViews * 0.21)),
                    max(0, (int) round($storeViews * 0.19)),
                    max(0, (int) round($storeViews * 0.20)),
                    max(0, (int) round($storeViews * 0.22)),
                ],
                'product' => [
                    max(0, (int) round($productViews * 0.16)),
                    max(0, (int) round($productViews * 0.22)),
                    max(0, (int) round($productViews * 0.20)),
                    max(0, (int) round($productViews * 0.19)),
                    max(0, (int) round($productViews * 0.23)),
                ],
            ],
            'All' => [
                'labels' => ['Jan', 'Mar', 'May', 'Jul', 'Sep', 'Nov', 'Now'],
                'store' => [
                    max(0, (int) round($storeViews * 0.08)),
                    max(0, (int) round($storeViews * 0.11)),
                    max(0, (int) round($storeViews * 0.13)),
                    max(0, (int) round($storeViews * 0.16)),
                    max(0, (int) round($storeViews * 0.15)),
                    max(0, (int) round($storeViews * 0.18)),
                    max(0, (int) round($storeViews * 0.19)),
                ],
                'product' => [
                    max(0, (int) round($productViews * 0.09)),
                    max(0, (int) round($productViews * 0.12)),
                    max(0, (int) round($productViews * 0.14)),
                    max(0, (int) round($productViews * 0.15)),
                    max(0, (int) round($productViews * 0.17)),
                    max(0, (int) round($productViews * 0.16)),
                    max(0, (int) round($productViews * 0.17)),
                ],
            ],
        ];

        $notifications = $request->user()->notifications()->latest()->limit(10)->get();
        $unreadNotificationsCount = $request->user()->unreadNotifications()->count();

        return view('shopkeeper.dashboard', compact('shop', 'stats', 'recentOrders', 'topListings', 'chartSeries', 'notifications', 'unreadNotificationsCount'));
    }

    public function markNotificationsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    public function saveShop(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'opening_time' => ['nullable', 'string'],
            'closing_time' => ['nullable', 'string'],
            'supports_ordering' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $shop = $user->shop;

        if ($shop) {
            $shop->update([
                ...$data,
                'supports_ordering' => $request->boolean('supports_ordering'),
            ]);

            return back()->with('success', 'Shop profile updated.');
        }

        $base = Str::slug($data['name']);
        $slug = $base;
        $i = 1;
        while (Shop::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        Shop::create([
            ...$data,
            'user_id' => $user->id,
            'slug' => $slug,
            'supports_ordering' => $request->boolean('supports_ordering'),
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            'is_verified' => false,
            'is_active' => false,
            'verification_status' => 'pending',
        ]);

        return back()->with('success', 'Shop created and submitted for admin verification.');
    }

    public function listings(Request $request): View
    {
        $shop = $request->user()->shop;
        $statusFilter = $request->query('status', 'all');

        $listingsQuery = $shop
            ? $shop->listings()->with('product.brand')->latest('updated_at')
            : null;

        if ($listingsQuery && $statusFilter === 'draft') {
            $listingsQuery->where('is_draft', true);
        } elseif ($listingsQuery && $statusFilter === 'active') {
            $listingsQuery->where('is_draft', false);
        }

        $listings = $listingsQuery ? $listingsQuery->paginate(20)->withQueryString() : collect();
        $draftsCount = $shop ? $shop->listings()->where('is_draft', true)->count() : 0;

        $products = Product::where('is_active', true)
            ->where(fn ($q) => $q->where('is_verified', true)->orWhere('created_by', $request->user()->id))
            ->orderBy('name')
            ->get(['id', 'name', 'unit']);

        return view('shopkeeper.listings', compact('shop', 'listings', 'products', 'draftsCount', 'statusFilter'));
    }

    public function barcodeLookup(Request $request, BarcodeLookupService $lookupService): JsonResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:64'],
        ]);

        return response()->json($lookupService->lookup($data['barcode']));
    }

    public function saveBarcodeSettings(Request $request): RedirectResponse
    {
        $shop = $request->user()->shop;
        if (! $shop) {
            return back()->withErrors(['shop' => 'Shop profile required.']);
        }

        $data = $request->validate([
            'barcode_pricing_mode' => ['required', 'in:immediate,later'],
        ]);

        $shop->update(['barcode_pricing_mode' => $data['barcode_pricing_mode']]);

        return back()->with('success', $data['barcode_pricing_mode'] === 'later'
            ? 'Barcode setting updated: scanned products will be saved as drafts to price later.'
            : 'Barcode setting updated: enter product price while scanning.');
    }

    public function barcodeSave(Request $request): RedirectResponse
    {
        $shop = $request->user()->shop;
        if (! $shop || ! $shop->is_verified) {
            return back()->withErrors(['shop' => 'Your shop must be verified by admin before adding listings.']);
        }

        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:64'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'name' => ['required', 'string', 'max:200'],
            'brand' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'save_as_draft' => ['nullable', 'boolean'],
        ]);

        $saveAsDraft = $request->boolean('save_as_draft')
            || (($shop->barcode_pricing_mode ?? 'immediate') === 'later' && ! filled($data['price'] ?? null));

        $price = (float) ($data['price'] ?? 0);
        if (! $saveAsDraft && $price <= 0) {
            return back()->withErrors(['price' => 'Please enter a valid price greater than 0, or save as draft.']);
        }

        $productId = $data['product_id'] ?? null;
        if (! $productId) {
            $existing = Product::where('barcode', $data['barcode'])->first();
            if ($existing) {
                $productId = $existing->id;
            } else {
                $brandId = null;
                if (filled($data['brand'] ?? null)) {
                    $brandSlug = Str::slug($data['brand']);
                    $brand = Brand::firstOrCreate(
                        ['slug' => $brandSlug ?: 'brand-' . Str::random(5)],
                        ['name' => trim((string) $data['brand']), 'is_active' => true]
                    );
                    $brandId = $brand->id;
                }

                $rawCategory = trim((string) ($data['category'] ?? ''));
                $rawCategory = trim((string) preg_replace('/^[a-z]{2}:/i', '', $rawCategory));
                $rawCategory = trim((string) explode(',', $rawCategory)[0]);

                $category = null;
                if ($rawCategory !== '') {
                    $catSlug = Str::slug($rawCategory);
                    $category = Category::where('slug', $catSlug)
                        ->orWhere('name', 'like', $rawCategory)
                        ->orWhere('name', 'like', "%{$rawCategory}%")
                        ->first();

                    if (! $category) {
                        $category = Category::create([
                            'name' => Str::title($rawCategory),
                            'slug' => $catSlug ?: 'cat-' . Str::random(5),
                            'is_active' => true,
                            'sort_order' => 99,
                        ]);
                    }
                }

                if (! $category) {
                    $category = Category::where('is_active', true)->orderBy('sort_order')->first()
                        ?? Category::firstOrCreate(['slug' => 'general'], ['name' => 'General', 'is_active' => true]);
                }

                $imageUrl = trim((string) ($data['image'] ?? '')) ?: null;
                if ($request->hasFile('image_file')) {
                    $dir = public_path('uploads/products');
                    if (! is_dir($dir)) {
                        mkdir($dir, 0755, true);
                    }
                    $file = $request->file('image_file');
                    $filename = 'prod_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
                    $file->move($dir, $filename);
                    $imageUrl = '/uploads/products/' . $filename;
                }

                $product = Product::withoutSyncingToSearch(fn () => Product::create([
                    'category_id' => $category->id,
                    'brand_id' => $brandId,
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'unit' => $data['unit'] ?? null,
                    'barcode' => $data['barcode'],
                    'images' => $imageUrl ? [$imageUrl] : [],
                    'is_active' => true,
                    'is_verified' => true,
                    'created_by' => $request->user()->id,
                ]));
                Cache::forget("barcode_lookup_ext_{$data['barcode']}");
                $productId = $product->id;
            }
        }

        $stockQty = (int) ($data['stock_quantity'] ?? 10);

        ShopListing::updateOrCreate(
            ['shop_id' => $shop->id, 'product_id' => $productId],
            [
                'price' => $price,
                'discount_type' => 'none',
                'discount_value' => 0,
                'stock_quantity' => $stockQty,
                'stock_status' => $stockQty > 0 ? 'in_stock' : 'out_of_stock',
                'is_active' => ! $saveAsDraft,
                'is_draft' => $saveAsDraft,
                'last_confirmed_at' => now(),
            ]
        );

        Cache::increment('nearbi_search_version');
        if (! $saveAsDraft) {
            SyncProductToSearch::dispatch((int) $productId);
        }

        return back()->with('success', $saveAsDraft
            ? "Saved \"{$data['name']}\" as a draft. Set its price whenever you are ready to publish."
            : "Added \"{$data['name']}\" at ₹" . number_format($price, 2) . ' to your live inventory!');
    }

    public function publishDraftListing(Request $request, ShopListing $listing): RedirectResponse
    {
        if ($listing->shop_id !== $request->user()->shop?->id) {
            abort(403);
        }

        $data = $request->validate([
            'price' => ['required', 'numeric', 'min:0.01'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
        ]);

        $stock = (int) ($data['stock_quantity'] ?? $listing->stock_quantity);
        $listing->update([
            'price' => $data['price'],
            'stock_quantity' => $stock,
            'stock_status' => $stock > 0 ? 'in_stock' : 'out_of_stock',
            'is_draft' => false,
            'is_active' => true,
            'last_confirmed_at' => now(),
        ]);

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch((int) $listing->product_id);

        return back()->with('success', 'Draft product priced and published live!');
    }

    public function destroyListing(Request $request, ShopListing $listing): RedirectResponse
    {
        if ($listing->shop_id !== $request->user()->shop?->id) {
            abort(403);
        }

        $productId = $listing->product_id;
        $listing->delete();

        Cache::increment('nearbi_search_version');
        if ($productId) {
            SyncProductToSearch::dispatch((int) $productId);
        }

        return back()->with('success', 'Product removed from your store.');
    }

    public function storeListing(Request $request): RedirectResponse
    {
        $shop = $request->user()->shop;
        if (! $shop || ! $shop->is_verified) {
            return back()->withErrors(['shop' => 'Your shop must be verified by admin before adding listings.']);
        }

        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'discount_type' => ['required', 'in:none,percent,flat'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
        ]);

        ShopListing::updateOrCreate(
            ['shop_id' => $shop->id, 'product_id' => $data['product_id']],
            [
                'price' => $data['price'],
                'discount_type' => $data['discount_type'],
                'discount_value' => $data['discount_value'] ?? 0,
                'stock_quantity' => $data['stock_quantity'],
                'stock_status' => $data['stock_quantity'] > 0 ? 'in_stock' : 'out_of_stock',
                'is_active' => true,
                'last_confirmed_at' => now(),
            ]
        );

        Cache::increment('nearbi_search_version');
        SyncProductToSearch::dispatch((int) $data['product_id']);

        return back()->with('success', 'Listing saved.');
    }

    public function confirmStock(Request $request, ShopListing $listing): RedirectResponse
    {
        if ($listing->shop_id !== $request->user()->shop?->id) {
            abort(403);
        }

        $listing->update([
            'last_confirmed_at' => now(),
            'stock_status' => $listing->stock_quantity > 0 ? 'in_stock' : 'out_of_stock',
        ]);
        Cache::increment('nearbi_search_version');

        return back()->with('success', 'Stock confirmed.');
    }

    public function upload(Request $request): View
    {
        $shop = $request->user()->shop;
        $uploadJobs = $shop
            ? $shop->uploadJobs()->latest()->limit(15)->get()
            : collect();

        return view('shopkeeper.upload', compact('shop', 'uploadJobs'));
    }

    public function uploadCsv(Request $request, UploadService $uploadService): RedirectResponse
    {
        $shop = $request->user()->shop;
        if (! $shop || ! $shop->is_verified) {
            return back()->withErrors(['shop' => 'Your shop must be verified first.']);
        }

        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240']]);
        $uploadService->queueSpreadsheetImport($shop, $request->file('file'));

        return back()->with('success', 'CSV/Excel upload queued for processing.');
    }

    public function ads(Request $request): View
    {
        $shop = $request->user()->shop;
        $ads = $shop ? $shop->ads()->latest()->get() : collect();
        $totalAdClicks = (int) $ads->sum('clicks');
        $storeViews = $shop ? (int) $shop->views_count : 0;
        $productViews = $shop
            ? (int) Product::whereHas('listings', fn ($q) => $q->where('shop_id', $shop->id)->where('is_active', true))->sum('views_count')
            : 0;

        return view('shopkeeper.ads', compact('shop', 'ads', 'totalAdClicks', 'storeViews', 'productViews'));
    }

    public function storeAd(Request $request): RedirectResponse
    {
        $shop = $request->user()->shop;
        if (! $shop) {
            return back()->withErrors(['shop' => 'Please complete your shop profile first.']);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'destination_type' => ['required', 'in:storefront,whatsapp,instagram,facebook,call,custom'],
            'destination_value' => ['nullable', 'string', 'max:255'],
            'whatsapp_message' => ['nullable', 'string', 'max:255'],
            'target_url' => ['nullable', 'string', 'max:255'],
            'placement' => ['required', 'in:left,right'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'target_location' => ['nullable', 'string', 'max:120'],
            'target_age_group' => ['nullable', 'string', 'max:40'],
            'target_religion' => ['nullable', 'string', 'max:60'],
        ]);

        $imageUrl = 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=600&q=80';
        if ($request->hasFile('image')) {
            $dir = public_path('uploads/ads');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $request->file('image');
            $filename = 'ad_' . $shop->id . '_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $imageUrl = '/uploads/ads/' . $filename;
        }

        $destType = $data['destination_type'];
        $destVal = trim((string) ($data['destination_value'] ?? ''));
        $targetUrl = match ($destType) {
            'storefront' => route('web.shop', $shop),
            'whatsapp' => 'https://wa.me/' . preg_replace('/\D+/', '', $destVal ?: (string) $shop->phone)
                . (filled($data['whatsapp_message'] ?? null) ? '?text=' . rawurlencode(trim((string) $data['whatsapp_message'])) : ''),
            'instagram' => 'https://instagram.com/' . ltrim(str_replace(['https://instagram.com/', 'https://www.instagram.com/'], '', $destVal), '@/'),
            'facebook' => 'https://facebook.com/' . ltrim(str_replace(['https://facebook.com/', 'https://www.facebook.com/'], '', $destVal), '/'),
            'call' => 'tel:' . preg_replace('/[^\d+]/', '', $destVal ?: (string) $shop->phone),
            default => trim((string) ($data['target_url'] ?? $destVal)) ?: route('web.shop', $shop),
        };

        Ad::create([
            'shop_id' => $shop->id,
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'badge_text' => '',
            'image_url' => $imageUrl,
            'target_url' => $targetUrl,
            'destination_type' => $destType,
            'placement' => $data['placement'],
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'target_location' => trim((string) ($data['target_location'] ?? '')) ?: 'All Locations',
            'target_age_group' => $data['target_age_group'] ?? 'all',
            'target_religion' => $data['target_religion'] ?? 'all',
            'sort_order' => 0,
            'is_active' => true,
            'clicks' => 0,
        ]);

        return back()->with('success', 'Your store ad is now live!');
    }

    public function toggleAd(Request $request, Ad $ad): RedirectResponse
    {
        if ($ad->shop_id !== $request->user()->shop?->id) {
            abort(403);
        }

        $ad->update(['is_active' => ! $ad->is_active]);

        return back()->with('success', 'Ad status updated.');
    }

    public function destroyAd(Request $request, Ad $ad): RedirectResponse
    {
        if ($ad->shop_id !== $request->user()->shop?->id) {
            abort(403);
        }

        $ad->delete();

        return back()->with('success', 'Ad removed.');
    }

    public function orders(Request $request): View
    {
        $shop = $request->user()->shop;
        $orders = $shop
            ? $shop->orders()->with(['customer', 'items'])->latest()->paginate(20)
            : collect();

        return view('shopkeeper.orders', compact('shop', 'orders'));
    }

    public function updateOrderStatus(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        if ($order->shop_id !== $request->user()->shop?->id) {
            abort(403);
        }

        $data = $request->validate(['status' => ['required', 'in:confirmed,preparing,ready,out_for_delivery,delivered']]);
        $orderService->updateStatus($order, $data['status']);

        return back()->with('success', "Order #{$order->order_number} updated to {$data['status']}.");
    }

    public function rejectOrder(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        if ($order->shop_id !== $request->user()->shop?->id) {
            abort(403);
        }

        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $orderService->rejectByShopkeeper($order, $data['reason']);

        return back()->with('success', "Order #{$order->order_number} rejected.");
    }
}
