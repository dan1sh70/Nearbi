<?php

namespace Tests\Feature;

use App\Services\OpenFoodFactsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OpenFoodFactsServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('openfoodfacts:api');
    }

    public function test_valid_barcode_status_1_maps_all_fields_and_sends_user_agent_and_fields(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 1,
                'product' => [
                    'product_name' => '  Amul &amp; Butter  ',
                    'brands' => 'Amul, GCMMF',
                    'quantity' => '500 g',
                    'categories' => 'en:dairies, en:butter',
                    'ingredients_text' => 'Pasteurized Butter &amp; Salt',
                    'image_front_url' => 'https://images.openfoodfacts.org/amul.jpg',
                    'nutriments' => [
                        'energy-kcal_100g' => '720',
                        'fat_100g' => 80,
                        'saturated-fat_100g' => 50.5,
                        'carbohydrates_100g' => 0.1,
                        'sugars_100g' => 'not-a-number',
                        'proteins_100g' => 0.5,
                        'salt_100g' => 1.8,
                        'unknown_key' => 999,
                    ],
                ],
            ], 200),
        ]);

        $service = app(OpenFoodFactsService::class);
        $result = $service->lookupWithFallbacks('8901262010016');

        $this->assertEquals('found', $result->status);
        $this->assertEquals('openfoodfacts', $result->source);
        $this->assertNotNull($result->data);
        $this->assertEquals('Amul & Butter', $result->data->name);
        $this->assertEquals('Amul', $result->data->brand);
        $this->assertEquals('500 g', $result->data->unit);
        $this->assertEquals(['dairies', 'butter'], $result->data->tags);
        $this->assertEquals('Pasteurized Butter & Salt', $result->data->description);
        $this->assertEquals('https://images.openfoodfacts.org/amul.jpg', $result->data->imageUrl);
        $this->assertFalse($result->data->needsReview);
        $this->assertEquals('Data from Open Food Facts (ODbL), images CC BY-SA', $result->data->meta['attribution']);
        $this->assertArrayHasKey('energy-kcal_100g', $result->data->nutriments);
        $this->assertSame(720.0, $result->data->nutriments['energy-kcal_100g']);
        $this->assertArrayNotHasKey('sugars_100g', $result->data->nutriments);
        $this->assertArrayNotHasKey('unknown_key', $result->data->nutriments);

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/api/v2/product/8901262010016.json')
                && $request->hasHeader('User-Agent', config('services.openfoodfacts.user_agent'))
                && str_contains($request->url(), 'fields=product_name');
        });
    }

    public function test_missing_fields_apply_defaults_and_flag_needs_review(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 1,
                'product' => [
                    'product_name' => '   ',
                    'brands' => '',
                    'quantity' => '',
                ],
            ], 200),
        ]);

        $result = app(OpenFoodFactsService::class)->lookupWithFallbacks('8901262010016');

        $this->assertEquals('found', $result->status);
        $this->assertEquals('Unnamed product', $result->data->name);
        $this->assertNull($result->data->brand);
        $this->assertNull($result->data->unit);
        $this->assertTrue($result->data->needsReview);
    }

    public function test_status_0_and_http_404_return_not_found(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response(['status' => 0], 200),
            'world.openbeautyfacts.org/*' => Http::response([], 404),
            'world.openproductsfacts.org/*' => Http::response([], 404),
        ]);

        $result = app(OpenFoodFactsService::class)->lookupWithFallbacks('8901262010016');

        $this->assertEquals('not_found', $result->status);
        $this->assertNull($result->data);
    }

    public function test_timeout_500_and_429_return_error_result(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([], 429, ['Retry-After' => '30']),
        ]);
        $r429 = app(OpenFoodFactsService::class)->lookupWithFallbacks('8901262010016');
        $this->assertEquals('error', $r429->status);
        $this->assertEquals('service_unavailable', $r429->error);

        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([], 500),
        ]);
        $r500 = app(OpenFoodFactsService::class)->lookupWithFallbacks('8901262010016');
        $this->assertEquals('error', $r500->status);

        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });
        $rTimeout = app(OpenFoodFactsService::class)->lookupWithFallbacks('8901262010016');
        $this->assertEquals('error', $rTimeout->status);
    }

    public function test_fallback_source_is_tried_after_openfoodfacts_returns_not_found(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response(['status' => 0], 200),
            'world.openbeautyfacts.org/*' => Http::response([
                'status' => 1,
                'product' => [
                    'product_name' => 'Himalaya Face Wash',
                    'brands' => 'Himalaya',
                    'quantity' => '150 ml',
                ],
            ], 200),
        ]);

        $result = app(OpenFoodFactsService::class)->lookupWithFallbacks('8901262010016');

        $this->assertEquals('found', $result->status);
        $this->assertEquals('openbeautyfacts', $result->source);
        $this->assertEquals('Himalaya Face Wash', $result->data->name);
    }

    public function test_upca_normalizes_to_ean13_and_invalid_barcodes_throw_validation(): void
    {
        $normalized = OpenFoodFactsService::validateAndNormalizeBarcode(' 036000291452 ');
        $this->assertEquals('0036000291452', $normalized);

        $this->expectException(ValidationException::class);
        OpenFoodFactsService::validateAndNormalizeBarcode('8901262010019'); // bad check digit
    }
}
