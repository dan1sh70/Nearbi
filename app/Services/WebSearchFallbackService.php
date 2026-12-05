<?php

namespace App\Services;

use App\DTOs\BarcodeLookupResult;
use App\DTOs\ExternalProductData;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WebSearchFallbackService
{
    public function lookup(string $ean13): BarcodeLookupResult
    {
        if (! config('services.web_search.enabled')) {
            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'web_search', 'status' => 'skipped', 'reason' => 'disabled'],
            ]);
        }

        $apiKey = (string) config('services.web_search.brave_key');
        if ($apiKey === '') {
            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'web_search', 'status' => 'skipped', 'reason' => 'missing_api_key'],
            ]);
        }

        $url = (string) config('services.web_search.brave_url', 'https://api.search.brave.com/res/v1/web/search');
        $timeout = max(1, (int) config('services.web_search.timeout', 5));

        try {
            $response = Http::withHeaders([
                'X-Subscription-Token' => $apiKey,
                'Accept' => 'application/json',
            ])->timeout($timeout)->connectTimeout($timeout)->get($url, [
                'q' => $ean13,
                'count' => 3,
            ]);
        } catch (Throwable $e) {
            Log::warning('Brave web search fallback failed.', ['barcode' => $ean13, 'error' => $e->getMessage()]);

            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'web_search', 'status' => 'error', 'reason' => 'connection_error'],
            ]);
        }

        if (! $response->successful()) {
            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'web_search', 'status' => 'not_found', 'reason' => 'http_' . $response->status()],
            ]);
        }

        $results = $response->json('web.results', []);
        if (! is_array($results) || empty($results)) {
            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'web_search', 'status' => 'not_found', 'reason' => 'no_web_results'],
            ]);
        }

        $rawTitle = (string) ($results[0]['title'] ?? '');
        $decoded = html_entity_decode($rawTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleanTitle = trim((string) preg_replace('/\s*[-|•].*$/', '', $decoded));
        if ($cleanTitle === '') {
            $cleanTitle = trim($decoded);
        }

        if ($cleanTitle === '') {
            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'web_search', 'status' => 'not_found', 'reason' => 'empty_title'],
            ]);
        }

        $dto = new ExternalProductData(
            barcode: $ean13,
            name: $cleanTitle,
            brand: null,
            unit: null,
            tags: [],
            description: null,
            imageUrl: null,
            nutriments: [],
            source: 'web_search',
            needsReview: true,
            meta: [
                'source' => 'web_search',
                'needs_review' => true,
                'attribution' => 'Candidate title from Brave Web Search',
            ],
        );

        return BarcodeLookupResult::foundExternal($dto, 'web_search', [
            ['source' => 'web_search', 'status' => 'hit', 'reason' => 'candidate_title_extracted'],
        ]);
    }
}
