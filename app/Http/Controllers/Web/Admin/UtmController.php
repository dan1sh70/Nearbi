<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\UtmLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UtmController extends Controller
{
    use ApiResponse;

    public function index(): View
    {
        $utmLinks = UtmLink::latest()->get();
        $totalClicks = (int) $utmLinks->sum('clicks');

        return view('admin.utm.index', compact('utmLinks', 'totalClicks'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'destination_path' => ['required', 'string', 'max:255'],
            'utm_source' => ['required', 'string', 'max:80'],
            'utm_medium' => ['required', 'string', 'max:80'],
            'utm_campaign' => ['required', 'string', 'max:100'],
            'utm_term' => ['nullable', 'string', 'max:100'],
            'utm_content' => ['nullable', 'string', 'max:100'],
        ]);

        $path = '/' . ltrim(trim($data['destination_path']), '/');

        $utm = UtmLink::create([
            'name' => $data['name'],
            'destination_path' => $path,
            'utm_source' => Str::slug($data['utm_source'], '_'),
            'utm_medium' => Str::slug($data['utm_medium'], '_'),
            'utm_campaign' => Str::slug($data['utm_campaign'], '_'),
            'utm_term' => filled($data['utm_term'] ?? null) ? Str::slug($data['utm_term'], '_') : null,
            'utm_content' => filled($data['utm_content'] ?? null) ? Str::slug($data['utm_content'], '_') : null,
            'is_active' => true,
        ]);

        return $this->successResponse($request, __('messages.admin.utm_created', ['name' => $utm->name]), [
            'utm' => $utm,
        ], 201);
    }

    public function toggle(Request $request, UtmLink $utmLink): JsonResponse|RedirectResponse
    {
        $utmLink->update(['is_active' => ! $utmLink->is_active]);

        return $this->successResponse($request, __('messages.admin.utm_toggled'), [
            'id' => $utmLink->id,
            'is_active' => (bool) $utmLink->is_active,
        ]);
    }

    public function destroy(Request $request, UtmLink $utmLink): JsonResponse|RedirectResponse
    {
        $id = $utmLink->id;
        $utmLink->delete();

        return $this->successResponse($request, __('messages.admin.utm_deleted'), ['id' => $id]);
    }
}
