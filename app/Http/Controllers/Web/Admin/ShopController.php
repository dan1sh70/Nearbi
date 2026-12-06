<?php

namespace App\Http\Controllers\Web\Admin;

use App\Events\ShopStatusChanged;
use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ShopController extends Controller
{
    use ApiResponse;
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $shops = Shop::with('user')
            ->when($status, fn ($q) => $q->where('verification_status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.shops.index', compact('shops', 'status'));
    }

    public function show(Shop $shop): View
    {
        $shop->load(['user', 'listings.product']);

        return view('admin.shops.show', compact('shop'));
    }

    public function approve(Request $request, Shop $shop): JsonResponse|RedirectResponse
    {
        $shop->update([
            'verification_status' => 'approved',
            'is_verified' => true,
            'is_active' => true,
            'rejection_reason' => null,
        ]);

        Cache::increment('nearbi_search_version');
        event(new ShopStatusChanged($shop->fresh(), 'approved'));

        return $this->successResponse($request, __('messages.admin.shop_approved', ['name' => $shop->name]), [
            'id' => $shop->id,
            'verification_status' => 'approved',
            'is_verified' => true,
            'is_active' => true,
        ]);
    }

    public function reject(Request $request, Shop $shop): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $shop->update([
            'verification_status' => 'rejected',
            'is_verified' => false,
            'is_active' => false,
            'rejection_reason' => $data['reason'],
        ]);

        Cache::increment('nearbi_search_version');
        event(new ShopStatusChanged($shop->fresh(), 'rejected', $data['reason']));

        return $this->successResponse($request, __('messages.admin.shop_rejected', ['name' => $shop->name]), [
            'id' => $shop->id,
            'verification_status' => 'rejected',
            'is_verified' => false,
            'is_active' => false,
        ]);
    }

    public function toggleActive(Request $request, Shop $shop): JsonResponse|RedirectResponse
    {
        $shop->update(['is_active' => ! $shop->is_active]);
        Cache::increment('nearbi_search_version');

        $msg = $shop->is_active
            ? __('messages.admin.shop_toggled_on', ['name' => $shop->name])
            : __('messages.admin.shop_toggled_off', ['name' => $shop->name]);

        return $this->successResponse($request, $msg, [
            'id' => $shop->id,
            'is_active' => (bool) $shop->is_active,
        ]);
    }
}
