<?php

namespace App\Http\Middleware;

use App\Models\UtmLink;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackUtmVisits
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->filled('utm_source') && $request->filled('utm_campaign')) {
            $source = $request->string('utm_source')->trim()->toString();
            $campaign = $request->string('utm_campaign')->trim()->toString();
            $medium = $request->string('utm_medium')->trim()->toString();

            $request->session()->put('utm_attribution', array_filter([
                'utm_source' => $source,
                'utm_medium' => $medium ?: null,
                'utm_campaign' => $campaign,
                'utm_term' => $request->input('utm_term'),
                'utm_content' => $request->input('utm_content'),
            ]));

            $query = UtmLink::where('is_active', true)
                ->where('utm_source', $source)
                ->where('utm_campaign', $campaign);

            if ($medium !== '') {
                $query->where('utm_medium', $medium);
            }

            $query->increment('clicks');
        }

        return $next($request);
    }
}
