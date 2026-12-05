<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BannerAdController extends Controller
{
    public function index(): View
    {
        $banners = Banner::orderBy('sort_order')->latest()->get();
        $ads = Ad::orderBy('sort_order')->latest()->get();

        return view('admin.marketing.index', compact('banners', 'ads'));
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'cta_text' => ['nullable', 'string', 'max:60'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'bg_color' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        Banner::create([
            ...$data,
            'cta_text' => $data['cta_text'] ?? 'Shop Now',
            'cta_url' => $data['cta_url'] ?? '/search?q=Amul',
            'bg_color' => $data['bg_color'] ?? '#2874F0',
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'Banner created.');
    }

    public function toggleBanner(Banner $banner): RedirectResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', 'Banner status updated.');
    }

    public function destroyBanner(Banner $banner): RedirectResponse
    {
        $banner->delete();

        return back()->with('success', 'Banner deleted.');
    }

    public function storeAd(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'target_url' => ['nullable', 'string', 'max:255'],
            'placement' => ['required', 'in:left,right'],
            'badge_text' => ['nullable', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        Ad::create([
            ...$data,
            'target_url' => $data['target_url'] ?? '/search?q=Amul',
            'badge_text' => $data['badge_text'] ?? 'Sponsored',
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'Ad card created.');
    }

    public function toggleAd(Ad $ad): RedirectResponse
    {
        $ad->update(['is_active' => ! $ad->is_active]);

        return back()->with('success', 'Ad status updated.');
    }

    public function destroyAd(Ad $ad): RedirectResponse
    {
        $ad->delete();

        return back()->with('success', 'Ad deleted.');
    }
}
