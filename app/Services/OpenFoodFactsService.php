<?php

namespace App\Services;

use App\DTOs\BarcodeLookupResult;
use App\DTOs\ExternalProductData;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

class OpenFoodFactsService
{
    private const FIELDS = 'product_name,brands,quantity,categories,ingredients_text,image_front_url,nutriments';

    private const ALLOWED_NUTRIMENTS = [
        'energy-kcal_100g',
        'fat_100g',
        'saturated-fat_100g',
        'carbohydrates_100g',
        'sugars_100g',
        'proteins_100g',
        'salt_100g',
    ];

    /**
     * Validate barcode format & GS1 check digit, and normalize UPC-A (12) to EAN-13.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public static function validateAndNormalizeBarcode(string $raw): string
    {
        $cleaned = preg_replace('/\s+/', '', $raw) ?? '';

        if (! preg_match('/^\d+$/', $cleaned) || ! in_array(strlen($cleaned), [8, 12, 13, 14], true)) {
            throw ValidationException::withMessages([
                'barcode' => ['Barcode must be 8, 12, 13, or 14 digits.'],
            ]);
        }

        if (! self::hasValidGs1CheckDigit($cleaned)) {
            throw ValidationException::withMessages([
                'barcode' => ['Invalid GS1 barcode check digit.'],
            ]);
        }

        if (strlen($cleaned) === 12) {
            return '0' . $cleaned;
        }

        return $cleaned;
    }

    public static function hasValidGs1CheckDigit(string $digits): bool
    {
        $len = strlen($digits);
        if ($len < 2) {
            return false;
        }

        $checkDigit = (int) $digits[$len - 1];
        $sum = 0;
        $pos = 0;

        for ($i = $len - 2; $i >= 0; $i--) {
            $weight = ($pos % 2 === 0) ? 3 : 1;
            $sum += ((int) $digits[$i]) * $weight;
            $pos++;
        }

        $expected = (10 - ($sum % 10)) % 10;

        return $expected === $checkDigit;
    }

    public function lookupWithFallbacks(string $ean13): BarcodeLookupResult
    {
        $sources = array_merge(
            [(string) config('services.openfoodfacts.base_url', 'https://world.openfoodfacts.org')],
            (array) config('services.openfoodfacts.fallback_sources', [])
        );

        $attempts = [];

        foreach ($sources as $baseUrl) {
            $baseUrl = rtrim((string) $baseUrl, '/');
            if ($baseUrl === '') {
                continue;
            }

            $sourceName = $this->sourceNameFromUrl($baseUrl);
            $result = $this->fetchFromBaseUrl($baseUrl, $ean13, $sourceName);

            if ($result->status === 'found') {
                $attempts[] = ['source' => $sourceName, 'status' => 'hit', 'reason' => 'matched'];

                return $result->withAttempts($attempts);
            }

            if ($result->status === 'error') {
                $attempts[] = ['source' => $sourceName, 'status' => 'error', 'reason' => $result->error ?? 'service_unavailable'];

                return $result->withAttempts($attempts);
            }

            $attempts[] = ['source' => $sourceName, 'status' => 'not_found', 'reason' => 'status_0_or_404'];
        }

        return BarcodeLookupResult::notFound(lookupAttempts: $attempts);
    }

    public function fetchFromBaseUrl(string $baseUrl, string $ean13, string $sourceName = 'openfoodfacts'): BarcodeLookupResult
    {
        if (RateLimiter::tooManyAttempts('openfoodfacts:api', 90)) {
            Log::warning('OpenFoodFacts rate limit reached.', ['barcode' => $ean13, 'source' => $sourceName]);

            return BarcodeLookupResult::error();
        }

        RateLimiter::hit('openfoodfacts:api', 60);

        $timeout = max(1, (int) config('services.openfoodfacts.timeout', 5));
        $retries = max(0, (int) config('services.openfoodfacts.retries', 2));
        $userAgent = (string) config('services.openfoodfacts.user_agent');
        $url = rtrim($baseUrl, '/') . '/api/v2/product/' . urlencode($ean13) . '.json';

        try {
            $response = Http::withHeaders(['User-Agent' => $userAgent])
                ->acceptJson()
                ->timeout($timeout)
                ->connectTimeout($timeout)
                ->retry(
                    $retries,
                    150,
                    fn (Throwable $e): bool => $e instanceof ConnectionException
                        || ($e instanceof RequestException && $e->response->serverError()),
                    throw: false
                )
                ->get($url, ['fields' => self::FIELDS]);
        } catch (Throwable $e) {
            Log::warning('OpenFoodFacts request failed.', [
                'barcode' => $ean13,
                'source' => $sourceName,
                'error' => $e->getMessage(),
            ]);

            return BarcodeLookupResult::error();
        }

        if ($response->status() === 429) {
            Log::warning('OpenFoodFacts rate limited (HTTP 429).', [
                'barcode' => $ean13,
                'source' => $sourceName,
                'retry_after' => $response->header('Retry-After'),
            ]);

            return BarcodeLookupResult::error();
        }

        if ($response->serverError()) {
            Log::warning('OpenFoodFacts server error.', [
                'barcode' => $ean13,
                'source' => $sourceName,
                'status' => $response->status(),
            ]);

            return BarcodeLookupResult::error();
        }

        if ($response->status() === 404 || ! $response->successful()) {
            return BarcodeLookupResult::notFound();
        }

        $payload = $response->json();
        if (! is_array($payload) || (int) ($payload['status'] ?? 0) !== 1 || ! is_array($payload['product'] ?? null)) {
            return BarcodeLookupResult::notFound();
        }

        $mapped = $this->mapProduct($ean13, $payload['product'], $sourceName);

        return BarcodeLookupResult::foundExternal($mapped, $sourceName);
    }

    private function mapProduct(string $ean13, array $raw, string $sourceName): ExternalProductData
    {
        $needsReview = false;

        $name = $this->cleanString($raw['product_name'] ?? null);
        if ($name === null) {
            $name = 'Unnamed product';
            $needsReview = true;
        }

        $brandsRaw = $this->cleanString($raw['brands'] ?? null);
        $brand = null;
        if ($brandsRaw !== null) {
            $firstBrand = $this->cleanString(explode(',', $brandsRaw)[0] ?? null);
            $brand = $firstBrand;
        }

        $unit = $this->cleanString($raw['quantity'] ?? null);
        $description = $this->cleanString($raw['ingredients_text'] ?? null);
        $imageUrl = $this->cleanString($raw['image_front_url'] ?? null);

        $tags = [];
        $categoriesRaw = $this->cleanString($raw['categories'] ?? null);
        if ($categoriesRaw !== null) {
            foreach (explode(',', $categoriesRaw) as $catPart) {
                $clean = $this->cleanString(preg_replace('/^[a-z]{2}:/i', '', trim($catPart)));
                if ($clean !== null) {
                    $tags[] = $clean;
                }
            }
            $tags = array_values(array_unique($tags));
        }

        $nutriments = [];
        if (is_array($raw['nutriments'] ?? null)) {
            foreach (self::ALLOWED_NUTRIMENTS as $key) {
                if (array_key_exists($key, $raw['nutriments']) && is_numeric($raw['nutriments'][$key])) {
                    $nutriments[$key] = (float) $raw['nutriments'][$key];
                }
            }
        }

        $meta = [
            'nutriments' => $nutriments,
            'source' => $sourceName,
            'attribution' => 'Data from Open Food Facts (ODbL), images CC BY-SA',
        ];

        return new ExternalProductData(
            barcode: $ean13,
            name: $name,
            brand: $brand,
            unit: $unit,
            tags: $tags,
            description: $description,
            imageUrl: $imageUrl,
            nutriments: $nutriments,
            source: $sourceName,
            needsReview: $needsReview,
            meta: $meta,
        );
    }

    private function cleanString(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $decoded = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $trimmed = trim(preg_replace('/\s+/', ' ', $decoded) ?? '');

        return $trimmed === '' ? null : $trimmed;
    }

    private function sourceNameFromUrl(string $baseUrl): string
    {
        $host = (string) parse_url($baseUrl, PHP_URL_HOST);

        return match (true) {
            str_contains($host, 'openbeautyfacts') => 'openbeautyfacts',
            str_contains($host, 'openproductsfacts') => 'openproductsfacts',
            default => 'openfoodfacts',
        };
    }
}
