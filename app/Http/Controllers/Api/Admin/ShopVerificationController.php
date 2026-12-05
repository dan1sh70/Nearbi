<?php

namespace App\Http\Controllers\Api\Admin;

use App\Events\ShopStatusChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\RejectShopRequest;
use App\Http\Resources\ShopResource;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ShopVerificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $shops = Shop::with('user')
            ->when($request->query('status'), fn ($q, $status) => $q->where('verification_status', $status))
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => ShopResource::collection($shops->items()),
            'meta' => [
                'current_page' => $shops->currentPage(),
                'last_page' => $shops->lastPage(),
                'per_page' => $shops->perPage(),
                'total' => $shops->total(),
            ],
        ]);
    }

    public function show(Shop $shop): JsonResponse
    {
        return response()->json([
            'shop' => new ShopResource($shop->load('user')),
        ]);
    }

    public function approve(Shop $shop): JsonResponse
    {
        $shop->update([
            'verification_status' => 'approved',
            'is_verified' => true,
            'is_active' => true,
            'rejection_reason' => null,
        ]);

        Cache::increment('nearbi_search_version');
        event(new ShopStatusChanged($shop->fresh(), 'approved'));

        return response()->json([
            'message' => 'Shop approved.',
            'shop' => new ShopResource($shop->fresh()),
        ]);
    }

    public function reject(RejectShopRequest $request, Shop $shop): JsonResponse
    {
        $reason = $request->validated('reason');

        $shop->update([
            'verification_status' => 'rejected',
            'is_verified' => false,
            'is_active' => false,
            'rejection_reason' => $reason,
        ]);

        Cache::increment('nearbi_search_version');
        event(new ShopStatusChanged($shop->fresh(), 'rejected', $reason));

        return response()->json([
            'message' => 'Shop rejected.',
            'shop' => new ShopResource($shop->fresh()),
        ]);
    }

    public function toggleActive(Shop $shop): JsonResponse
    {
        $shop->update(['is_active' => ! $shop->is_active]);
        Cache::increment('nearbi_search_version');

        return response()->json([
            'message' => 'Shop active status toggled.',
            'shop' => new ShopResource($shop->fresh()),
        ]);
    }
}
