<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\SearchLog;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'stats' => [
                'users_total' => User::count(),
                'customers_count' => User::where('role', 'customer')->count(),
                'shopkeepers_count' => User::where('role', 'shopkeeper')->count(),
                'shops_total' => Shop::count(),
                'shops_pending' => Shop::where('verification_status', 'pending')->count(),
                'shops_verified' => Shop::where('is_verified', true)->count(),
                'products_total' => Product::count(),
                'products_unverified' => Product::where('is_verified', false)->count(),
                'listings_total' => ShopListing::count(),
                'orders_total' => Order::count(),
                'searches_total' => SearchLog::count(),
                'searches_not_found' => SearchLog::where('results_count', 0)->count(),
            ],
        ]);
    }

    public function searchInsights(Request $request): JsonResponse
    {
        $days = max(1, min(90, (int) $request->query('days', 30)));
        $since = now()->subDays($days);

        $topQueries = SearchLog::select('query', DB::raw('COUNT(*) as search_count'), DB::raw('AVG(results_count) as avg_results'))
            ->where('created_at', '>=', $since)
            ->groupBy('query')
            ->orderByDesc('search_count')
            ->limit(20)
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
            ->limit(20)
            ->get();

        return response()->json([
            'period_days' => $days,
            'top_queries' => $topQueries,
            'top_not_found_by_area' => $topNotFoundByArea,
        ]);
    }
}
