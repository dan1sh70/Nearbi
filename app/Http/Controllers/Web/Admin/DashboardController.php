<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\SearchLog;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'users_total' => User::count(),
            'shops_pending' => Shop::where('verification_status', 'pending')->count(),
            'shops_verified' => Shop::where('is_verified', true)->count(),
            'products_total' => Product::count(),
            'products_unverified' => Product::where('is_verified', false)->count(),
            'listings_total' => ShopListing::count(),
            'orders_total' => Order::count(),
            'searches_not_found' => SearchLog::where('results_count', 0)->count(),
            'product_views_total' => (int) Product::sum('views_count'),
            'store_views_total' => (int) Shop::sum('views_count'),
        ];

        $topViewedProducts = Product::where('is_active', true)->orderByDesc('views_count')->limit(5)->get();
        $topViewedShops = Shop::activeAndVerified()->orderByDesc('views_count')->limit(5)->get();

        $pendingShops = Shop::with('user')
            ->where('verification_status', 'pending')
            ->latest()
            ->limit(5)
            ->get();

        $topMisses = SearchLog::select('query', DB::raw('COUNT(*) as miss_count'))
            ->where('results_count', 0)
            ->groupBy('query')
            ->orderByDesc('miss_count')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'pendingShops', 'topMisses', 'topViewedProducts', 'topViewedShops'));
    }

    public function searchInsights(Request $request): View
    {
        $days = max(1, min(90, (int) $request->query('days', 30)));
        $since = now()->subDays($days);

        $topQueries = SearchLog::select('query', DB::raw('COUNT(*) as search_count'), DB::raw('ROUND(AVG(results_count), 1) as avg_results'))
            ->where('created_at', '>=', $since)
            ->groupBy('query')
            ->orderByDesc('search_count')
            ->limit(25)
            ->get();

        $topNotFoundByArea = SearchLog::select(
            'query',
            DB::raw('ROUND(lat, 2) as area_lat'),
            DB::raw('ROUND(lng, 2) as area_lng'),
            DB::raw('COUNT(*) as miss_count')
        )
            ->where('created_at', '>=', $since)
            ->where('results_count', 0)
            ->groupBy('query', DB::raw('ROUND(lat, 2)'), DB::raw('ROUND(lng, 2)'))
            ->orderByDesc('miss_count')
            ->limit(25)
            ->get();

        return view('admin.search-insights', compact('days', 'topQueries', 'topNotFoundByArea'));
    }
}
