<?php

namespace App\Services;

use App\DTOs\BarcodeLookupResult;
use App\DTOs\ExternalProductData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class UpcItemDbService
{
    public const DAILY_LIMIT = 100;
    public const MINUTE_LIMIT = 6;

    public static function dailyQuotaKey(): string
    {
        return 'upcitemdb:daily:' . now()->toDateString();
    }

    public function lookup(string $ean13): BarcodeLookupResult
    {
        if (RateLimiter::tooManyAttempts('upcitemdb:minute', self::MINUTE_LIMIT)) {
            Log::warning('UPCitemdb per-minute rate limit reached; skipping.', ['barcode' => $ean13]);

            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'upcitemdb', 'status' => 'skipped', 'reason' => 'minute_rate_limit_exceeded'],
            ]);
        }

        $dailyKey = self::dailyQuotaKey();
        $dailyCount = (int) Cache::get($dailyKey, 0);
        if ($dailyCount >= self::DAILY_LIMIT) {
            Log::warning('UPCitemdb daily quota exhausted; skipping.', ['barcode' => $ean13, 'count' => $dailyCount]);

            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'upcitemdb', 'status' => 'skipped', 'reason' => 'daily_quota_exhausted'],
            ]);
        }

        RateLimiter::hit('upcitemdb:minute', 60);
        if (! Cache::has($dailyKey)) {
            Cache::put($dailyKey, 1, now()->endOfDay());
        } else {
            Cache::increment($dailyKey);
        }

        $key = config('services.upcitemdb.key');
        $useV1 = filled($key);
        $url = $useV1
            ? (string) config('services.upcitemdb.v1_url', 'https://api.upcitemdb.com/prod/v1/lookup')
            : (string) config('services.upcitemdb.trial_url', 'https://api.upcitemdb.com/prod/trial/lookup');
        $timeout = max(1, (int) config('services.upcitemdb.timeout', 5));

        try {
            $request = Http::acceptJson()->timeout($timeout)->connectTimeout($timeout);
            if ($useV1) {
                $request = $request->withHeaders(['user_key' => (string) $key]);
            }

            $response = $request->get($url, ['upc' => $ean13]);
        } catch (Throwable $e) {
            Log::warning('UPCitemdb request failed.', ['barcode' => $ean13, 'error' => $e->getMessage()]);

            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'upcitemdb', 'status' => 'error', 'reason' => 'connection_error'],
            ]);
        }

        if ($response->status() === 429) {
            Log::warning('UPCitemdb HTTP 429 rate limit; skipping.', ['barcode' => $ean13]);

            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'upcitemdb', 'status' => 'skipped', 'reason' => 'http_429_rate_limited'],
            ]);
        }

        if (! $response->successful()) {
            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'upcitemdb', 'status' => 'not_found', 'reason' => 'http_' . $response->status()],
            ]);
        }

        $item = $response->json('items.0');
        if (! is_array($item)) {
            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'upcitemdb', 'status' => 'not_found', 'reason' => 'no_matching_items'],
            ]);
        }

        $name = trim(html_entity_decode((string) ($item['title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($name === '') {
            return BarcodeLookupResult::notFound(lookupAttempts: [
                ['source' => 'upcitemdb', 'status' => 'not_found', 'reason' => 'missing_title'],
            ]);
        }

        $brand = trim((string) ($item['brand'] ?? '')) ?: null;
        $unit = trim((string) ($item['size'] ?? '')) ?: null;
        $description = trim((string) ($item['description'] ?? '')) ?: null;
        $categoryRaw = trim((string) ($item['category'] ?? ''));
        $tags = $categoryRaw !== '' ? array_values(array_filter(array_map('trim', explode('>', $categoryRaw)))) : [];

        $dto = new ExternalProductData(
            barcode: $ean13,
            name: $name,
            brand: $brand,
            unit: $unit,
            tags: $tags,
            description: $description,
            imageUrl: null,
            nutriments: [],
            source: 'upcitemdb',
            needsReview: empty($tags),
            meta: [
                'source' => 'upcitemdb',
                'attribution' => 'Data from UPCitemdb',
            ],
        );

        return BarcodeLookupResult::foundExternal($dto, 'upcitemdb', [
            ['source' => 'upcitemdb', 'status' => 'hit', 'reason' => $useV1 ? 'v1_match' : 'trial_match'],
        ]);
    }
}
