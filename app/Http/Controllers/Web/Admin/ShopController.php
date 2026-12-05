<?php

namespace App\Http\Controllers\Web\Admin;

use App\Events\ShopStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ShopController extends Controller
{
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

    public function approve(Shop $shop): RedirectResponse
    {
        $shop->update([
            'verification_status' => 'approved',
            'is_verified' => true,
            'is_active' => true,
            'rejection_reason' => null,
        ]);

        Cache::increment('nearbi_search_version');
        event(new ShopStatusChanged($shop->fresh(), 'approved'));

        return back()->with('success', "Shop \"{$shop->name}\" approved.");
    }

    public function reject(Request $request, Shop $shop): RedirectResponse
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

        return back()->with('success', "Shop \"{$shop->name}\" rejected.");
    }

    public function toggleActive(Shop $shop): RedirectResponse
    {
        $shop->update(['is_active' => ! $shop->is_active]);
        Cache::increment('nearbi_search_version');

        return back()->with('success', "Shop \"{$shop->name}\" status updated.");
    }
}
