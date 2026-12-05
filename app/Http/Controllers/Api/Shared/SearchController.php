<?php

namespace App\Http\Controllers\Api\Shared;

use App\Http\Controllers\Controller;
use App\Http\Requests\Search\MapMarkersRequest;
use App\Http\Requests\Search\SearchRequest;
use App\Jobs\LogSearchQuery;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(private SearchService $searchService) {}

    public function search(SearchRequest $request): JsonResponse
    {
        $params = $request->validated();
        $result = $this->searchService->searchNearby($params);

        $radius = min(
            (float) config('nearbi.discovery.max_radius_km', 25),
            (float) ($params['radius'] ?? config('nearbi.discovery.default_radius_km', 5))
        );

        LogSearchQuery::dispatch(
            $request->user('sanctum')?->id,
            $params['q'],
            (float) $params['lat'],
            (float) $params['lng'],
            $radius,
            (int) ($result['meta']['total'] ?? 0)
        );

        return response()->json($result);
    }

    public function markers(MapMarkersRequest $request): JsonResponse
    {
        $params = $request->validated();
        $maxRadius = (float) config('nearbi.discovery.max_radius_km', 25);
        $radius = min($maxRadius, (float) ($params['radius'] ?? config('nearbi.discovery.default_radius_km', 5)));

        $markers = $this->searchService->mapMarkers(
            isset($params['product_id']) ? (int) $params['product_id'] : null,
            $params['q'] ?? null,
            (float) $params['lat'],
            (float) $params['lng'],
            $radius,
            (bool) ($params['in_stock'] ?? true),
            array_key_exists('open_now', $params) ? (bool) $params['open_now'] : null
        );

        return response()->json([
            'data' => $markers,
        ]);
    }

    public function suggest(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:100'],
        ]);

        $suggestions = $this->searchService->suggest($request->query('q'));

        return response()->json([
            'data' => $suggestions,
        ]);
    }
}
