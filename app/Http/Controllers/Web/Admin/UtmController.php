<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\UtmLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UtmController extends Controller
{
    public function index(): View
    {
        $utmLinks = UtmLink::latest()->get();
        $totalClicks = (int) $utmLinks->sum('clicks');

        return view('admin.utm.index', compact('utmLinks', 'totalClicks'));
    }

    public function store(Request $request): RedirectResponse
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

        UtmLink::create([
            'name' => $data['name'],
            'destination_path' => $path,
            'utm_source' => Str::slug($data['utm_source'], '_'),
            'utm_medium' => Str::slug($data['utm_medium'], '_'),
            'utm_campaign' => Str::slug($data['utm_campaign'], '_'),
            'utm_term' => filled($data['utm_term'] ?? null) ? Str::slug($data['utm_term'], '_') : null,
            'utm_content' => filled($data['utm_content'] ?? null) ? Str::slug($data['utm_content'], '_') : null,
            'is_active' => true,
        ]);

        return back()->with('success', 'UTM tracking link created.');
    }

    public function toggle(UtmLink $utmLink): RedirectResponse
    {
        $utmLink->update(['is_active' => ! $utmLink->is_active]);

        return back()->with('success', 'UTM link status updated.');
    }

    public function destroy(UtmLink $utmLink): RedirectResponse
    {
        $utmLink->delete();

        return back()->with('success', 'UTM link deleted.');
    }
}
