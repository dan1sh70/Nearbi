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
}
