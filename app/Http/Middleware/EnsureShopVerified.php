<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureShopVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $shop = $request->user()?->shop;

        if (! $shop) {
            return response()->json([
                'message' => 'You must create a shop first.',
            ], Response::HTTP_FORBIDDEN);
        }

        if (! $shop->is_verified) {
            return response()->json([
                'message' => 'Your shop is pending admin verification.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
