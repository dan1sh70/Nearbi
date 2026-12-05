<?php

namespace Tests\Feature;

use App\Jobs\DownloadProductImageJob;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\User;
use App\Services\CatalogueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class BarcodeSearchTest extends TestCase
{
    use RefreshDatabase;

    private function makeShopkeeper(): array
    {
        $user = User::create([
            'name' => 'Barcode SK',
            'email' => uniqid('bsk_') . '@nearbi.com',
            'password' => 'password',
            'role' => 'shopkeeper',
        ]);

        $shop = Shop::create([
            'user_id' => $user->id,
            'name' => 'Barcode Mart',
            'slug' => 'barcode-mart-' . $user->id,
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        return [$user, $shop];
    }

    public function test_invalid_check_digit_and_wrong_length_return_422_with_no_http_call(): void
    {
        Http::fake();
        [$user] = $this->makeShopkeeper();

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '12345'])
            ->assertStatus(422);

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '8901262010019'])
            ->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_local_db_match_short_circuits_before_any_external_call(): void
    {
        Http::fake();
        [$user, $shop] = $this->makeShopkeeper();
        $cat = Category::create(['name' => 'Dairy', 'slug' => 'dairy']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Local Butter',
            'slug' => 'local-butter',
            'barcode' => '8901262010016',
            'is_active' => true,
            'is_verified' => true,
        ]));
        ShopListing::create([
            'shop_id' => $shop->id,
            'product_id' => $product->id,
            'price' => 55,
            'discount_type' => 'none',
            'discount_value' => 0,
            'stock_quantity' => 5,
            'stock_status' => 'in_stock',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '8901262010016'])
            ->assertOk()
            ->assertJsonPath('source', 'nearbi')
            ->assertJsonPath('already_listed', true)
            ->assertJsonPath('product.id', $product->id);

        Http::assertNothingSent();
    }

    public function test_second_lookup_uses_cache_and_not_found_is_cached(): void
    {
        RateLimiter::clear('openfoodfacts:api');
        Cache::flush();

        Http::fake([
            'world.openfoodfacts.org/api/v2/product/8901262010016.json*' => Http::response([
                'status' => 1,
                'product' => [
                    'product_name' => 'Cached Butter',
                    'brands' => 'Amul',
                    'quantity' => '100 g',
                ],
            ], 200),
            '*' => Http::response(['status' => 0], 404),
        ]);

        [$user] = $this->makeShopkeeper();

        // First hit: external call
        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '8901262010016'])
            ->assertOk()
            ->assertJsonPath('source', 'openfoodfacts')
            ->assertJsonPath('product.name', 'Cached Butter');

        Http::assertSentCount(1);

        // Second hit: cached (no new HTTP calls)
        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '8901262010016'])
            ->assertOk()
            ->assertJsonPath('product.name', 'Cached Butter');

        Http::assertSentCount(1);

        // Not-found caching
        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '0036000291452'])
            ->assertStatus(404);

        $countAfterFirstNotFound = count(Http::recorded());
        $this->assertTrue(Cache::has('off:barcode:0036000291452'));

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '0036000291452'])
            ->assertStatus(404);

        $this->assertCount($countAfterFirstNotFound, Http::recorded());
    }

    public function test_external_503_returns_clean_503_json(): void
    {
        RateLimiter::clear('openfoodfacts:api');
        Cache::flush();

        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([], 500),
        ]);

        [$user] = $this->makeShopkeeper();

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '8901262010016'])
            ->assertStatus(503)
            ->assertJsonPath('message', 'Product lookup is temporarily unavailable. You can enter details manually.');
    }

    public function test_confirm_barcode_creates_unverified_product_dispatches_image_job_and_creates_listing(): void
    {
        Queue::fake();
        RateLimiter::clear('openfoodfacts:api');
        Cache::flush();

        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 1,
                'product' => [
                    'product_name' => 'Amul Taaza Milk',
                    'brands' => 'Amul',
                    'quantity' => '1 L',
                    'categories' => 'en:beverages, en:milk',
                    'image_front_url' => 'https://images.openfoodfacts.org/taaza.jpg',
                ],
            ], 200),
        ]);

        Category::create(['name' => 'Beverages', 'slug' => 'beverages', 'is_active' => true]);
        [$user, $shop] = $this->makeShopkeeper();

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode/confirm', [
                'barcode' => '8901262010016',
                'price' => 72,
                'stock_quantity' => 15,
            ])
            ->assertStatus(201)
            ->assertJsonPath('product.name', 'Amul Taaza Milk')
            ->assertJsonPath('product.is_verified', false);

        $product = Product::where('barcode', '8901262010016')->firstOrFail();
        $this->assertEquals('openfoodfacts', $product->source);
        $this->assertFalse($product->is_verified);
        $this->assertEquals('https://images.openfoodfacts.org/taaza.jpg', $product->image_url);

        Queue::assertPushed(DownloadProductImageJob::class, fn (DownloadProductImageJob $job) => $job->productId === $product->id);
        $this->assertDatabaseHas('shop_listings', [
            'shop_id' => $shop->id,
            'product_id' => $product->id,
            'price' => 72,
        ]);
    }

    public function test_fallthrough_chain_reaches_upcitemdb_trial_and_v1_and_records_lookup_attempts(): void
    {
        RateLimiter::clear('openfoodfacts:api');
        RateLimiter::clear('upcitemdb:minute');
        Cache::flush();

        Http::fake([
            'world.openfoodfacts.org/*' => Http::response(['status' => 0], 200),
            'world.openbeautyfacts.org/*' => Http::response(['status' => 0], 200),
            'world.openproductsfacts.org/*' => Http::response(['status' => 0], 200),
            'api.upcitemdb.com/prod/trial/*' => Http::response([
                'items' => [[
                    'title' => 'Classmate Spiral Notebook',
                    'brand' => 'Classmate',
                    'size' => '172 pages',
                    'category' => 'Office Supplies > Notebooks',
                    'images' => ['https://example.com/notebook.jpg'],
                ]],
            ], 200),
        ]);

        [$user] = $this->makeShopkeeper();

        $res = $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '8906078263632'])
            ->assertOk()
            ->assertJsonPath('source', 'upcitemdb')
            ->assertJsonPath('product.name', 'Classmate Spiral Notebook');

        $attempts = collect($res->json('lookup_attempts'))->pluck('source')->all();
        $this->assertEquals([
            'nearbi',
            'cache',
            'openfoodfacts',
            'openbeautyfacts',
            'openproductsfacts',
            'upcitemdb',
        ], $attempts);

        // Now verify v1 endpoint + user_key header when key is configured
        Cache::flush();
        config(['services.upcitemdb.key' => 'test-v1-key']);
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response(['status' => 0], 200),
            'world.openbeautyfacts.org/*' => Http::response(['status' => 0], 200),
            'world.openproductsfacts.org/*' => Http::response(['status' => 0], 200),
            'api.upcitemdb.com/prod/v1/*' => Http::response([
                'items' => [[
                    'title' => 'V1 Notebook',
                    'brand' => 'ITC',
                ]],
            ], 200),
        ]);

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '8906078263632'])
            ->assertOk()
            ->assertJsonPath('source', 'upcitemdb')
            ->assertJsonPath('product.name', 'V1 Notebook');

        Http::assertSent(fn ($req) => str_contains($req->url(), 'prod/v1/lookup') && $req->hasHeader('user_key', 'test-v1-key'));
    }

    public function test_upcitemdb_quota_exhaustion_skips_source_cleanly(): void
    {
        RateLimiter::clear('openfoodfacts:api');
        RateLimiter::clear('upcitemdb:minute');
        Cache::flush();

        // Exhaust daily quota (100/day)
        Cache::put(\App\Services\UpcItemDbService::dailyQuotaKey(), 100, now()->endOfDay());

        Http::fake([
            'world.openfoodfacts.org/*' => Http::response(['status' => 0], 200),
            'world.openbeautyfacts.org/*' => Http::response(['status' => 0], 200),
            'world.openproductsfacts.org/*' => Http::response(['status' => 0], 200),
        ]);

        [$user] = $this->makeShopkeeper();

        $res = $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '8906078263632'])
            ->assertStatus(404);

        $upcAttempt = collect($res->json('lookup_attempts'))->firstWhere('source', 'upcitemdb');
        $this->assertEquals('skipped', $upcAttempt['status']);
        $this->assertEquals('daily_quota_exhausted', $upcAttempt['reason']);

        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'upcitemdb.com'));
    }

    public function test_web_search_fallback_disabled_by_default_and_never_saves_images_when_enabled(): void
    {
        Queue::fake();
        RateLimiter::clear('openfoodfacts:api');
        RateLimiter::clear('upcitemdb:minute');
        Cache::flush();

        Http::fake([
            'world.openfoodfacts.org/*' => Http::response(['status' => 0], 200),
            'world.openbeautyfacts.org/*' => Http::response(['status' => 0], 200),
            'world.openproductsfacts.org/*' => Http::response(['status' => 0], 200),
            'api.upcitemdb.com/*' => Http::response(['items' => []], 200),
            'api.search.brave.com/*' => Http::response([
                'web' => [
                    'results' => [[
                        'title' => 'Parle Hide & Seek Cookies 200g - Amazon.in',
                        'thumbnail' => ['src' => 'https://example.com/should-never-be-saved.jpg'],
                    ]],
                ],
            ], 200),
        ]);

        [$user] = $this->makeShopkeeper();

        // 1. Disabled by default: Brave API is never called
        $resDisabled = $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '8906078263632'])
            ->assertStatus(404);

        $webAttempt = collect($resDisabled->json('lookup_attempts'))->firstWhere('source', 'web_search');
        $this->assertEquals('skipped', $webAttempt['status']);
        $this->assertEquals('disabled', $webAttempt['reason']);
        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'api.search.brave.com'));

        // 2. Enabled with key: extracts title only, marks needs_review=true, never saves image
        Cache::flush();
        config([
            'services.web_search.enabled' => true,
            'services.web_search.brave_key' => 'brave-test-key',
        ]);

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '8906078263632'])
            ->assertOk()
            ->assertJsonPath('source', 'web_search')
            ->assertJsonPath('needs_review', true)
            ->assertJsonPath('product.name', 'Parle Hide & Seek Cookies 200g')
            ->assertJsonPath('product.image_url', null);

        // Confirming web_search product must NOT store image_url or dispatch DownloadProductImageJob
        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode/confirm', [
                'barcode' => '8906078263632',
                'price' => 35,
                'stock_quantity' => 20,
            ])
            ->assertStatus(201);

        $product = Product::where('barcode', '8906078263632')->firstOrFail();
        $this->assertEquals('web_search', $product->source);
        $this->assertFalse($product->is_verified);
        $this->assertNull($product->image_url);
        Queue::assertNotPushed(DownloadProductImageJob::class);
    }
}
