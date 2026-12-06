<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Ad;
use App\Models\Banner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BannerAdController extends Controller
{
    use ApiResponse;

    public function index(): View
    {
        $banners = Banner::orderBy('sort_order')->latest()->get();
        $ads = Ad::orderBy('sort_order')->latest()->get();

        return view('admin.marketing.index', compact('banners', 'ads'));
    }

    public function storeBanner(Request $request): JsonResponse|RedirectResponse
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

        $banner = Banner::create([
            ...$data,
            'cta_text' => $data['cta_text'] ?? 'Shop Now',
            'cta_url' => $data['cta_url'] ?? '/search?q=Amul',
            'bg_color' => $data['bg_color'] ?? '#2874F0',
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return $this->successResponse($request, __('messages.admin.banner_created'), ['banner' => $banner], 201);
    }

    public function toggleBanner(Request $request, Banner $banner): JsonResponse|RedirectResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return $this->successResponse($request, __('messages.admin.banner_toggled'), [
            'id' => $banner->id,
            'is_active' => (bool) $banner->is_active,
        ]);
    }

    public function destroyBanner(Request $request, Banner $banner): JsonResponse|RedirectResponse
    {
        $id = $banner->id;
        $banner->delete();

        return $this->successResponse($request, __('messages.admin.banner_deleted'), ['id' => $id]);
    }

    public function storeAd(Request $request): JsonResponse|RedirectResponse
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

        $ad = Ad::create([
            ...$data,
            'target_url' => $data['target_url'] ?? '/search?q=Amul',
            'badge_text' => $data['badge_text'] ?? 'Sponsored',
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return $this->successResponse($request, __('messages.admin.ad_created'), ['ad' => $ad], 201);
    }

    public function toggleAd(Request $request, Ad $ad): JsonResponse|RedirectResponse
    {
        $ad->update(['is_active' => ! $ad->is_active]);

        return $this->successResponse($request, __('messages.admin.ad_toggled'), [
            'id' => $ad->id,
            'is_active' => (bool) $ad->is_active,
        ]);
    }

    public function destroyAd(Request $request, Ad $ad): JsonResponse|RedirectResponse
    {
        $id = $ad->id;
        $ad->delete();

        return $this->successResponse($request, __('messages.admin.ad_deleted'), ['id' => $id]);
    }
}
