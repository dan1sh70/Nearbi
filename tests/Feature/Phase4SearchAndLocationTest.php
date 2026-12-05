<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SearchLog;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class Phase4SearchAndLocationTest extends TestCase
{
    use RefreshDatabase;

    private function createShopWithListing(
        string $name,
        float $lat,
        float $lng,
        Product $product,
        float $price,
        string $discountType = 'none',
        float $discountValue = 0,
        string $stockStatus = 'in_stock',
        bool $isVerified = true,
        bool $isActive = true
    ): Shop {
        $owner = User::create([
            'name' => "{$name} Owner",
            'email' => uniqid('owner_') . '@nearbi.com',
            'password' => 'password',
            'role' => 'shopkeeper',
        ]);

        $shop = Shop::create([
            'user_id' => $owner->id,
            'name' => $name,
            'slug' => uniqid('shop-'),
            'phone' => '+919800000000',
            'address' => 'Test Market Road',
            'city' => 'Bengaluru',
            'latitude' => $lat,
            'longitude' => $lng,
            'is_verified' => $isVerified,
            'is_active' => $isActive,
            'verification_status' => $isVerified ? 'approved' : 'pending',
            'opening_time' => '00:00:00',
            'closing_time' => '23:59:59',
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
        ]);

        ShopListing::create([
            'shop_id' => $shop->id,
            'product_id' => $product->id,
            'price' => $price,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'stock_quantity' => $stockStatus === 'out_of_stock' ? 0 : 10,
            'stock_status' => $stockStatus,
            'is_active' => true,
            'last_confirmed_at' => now(),
        ]);

        return $shop;
    }

    public function test_search_radius_excludes_far_shops_and_computes_exact_distance(): void
    {
        $cat = Category::create(['name' => 'Dairy', 'slug' => 'dairy']);
        $brand = Brand::create(['name' => 'Amul', 'slug' => 'amul']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'brand_id' => $brand->id,
            'name' => 'Amul Butter',
            'slug' => 'amul-butter-500g',
            'unit' => '500g',
            'is_active' => true,
            'is_verified' => true,
        ]));

        // Center: 12.9716, 77.5946
        // Inside: 12.9816, 77.5946 (~1.11 km north)
        $nearShop = $this->createShopWithListing('Near Store', 12.9816, 77.5946, $product, 285, 'percent', 5);

        // Outside 5 km: 13.0616, 77.5946 (~10.01 km north)
        $this->createShopWithListing('Far Store', 13.0616, 77.5946, $product, 250);

        $response = $this->getJson('/api/search?q=Amul+Butter&lat=12.9716&lng=77.5946&radius=5');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.product.id', $product->id)
            ->assertJsonPath('data.0.summary.shop_count', 1)
            ->assertJsonCount(1, 'data.0.shops')
            ->assertJsonPath('data.0.shops.0.shop_id', $nearShop->id)
            ->assertJsonPath('data.0.shops.0.discount_label', '5% off');

        $distance = $response->json('data.0.shops.0.distance_km');
        $this->assertEqualsWithDelta(1.11, $distance, 0.05);

        // Search log recorded
        $this->assertDatabaseHas('search_logs', [
            'query' => 'Amul Butter',
            'results_count' => 1,
        ]);
    }

    public function test_unapproved_or_inactive_shop_never_appears(): void
    {
        $cat = Category::create(['name' => 'Pharmacy', 'slug' => 'pharmacy']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Paracetamol 500mg',
            'slug' => 'paracetamol-500mg',
            'unit' => '15 tablets',
            'is_active' => true,
            'is_verified' => true,
        ]));

        $this->createShopWithListing('Pending Shop', 12.9720, 77.5950, $product, 30, 'none', 0, 'in_stock', false, false);
        $this->createShopWithListing('Inactive Shop', 12.9720, 77.5950, $product, 30, 'none', 0, 'in_stock', true, false);
        $activeShop = $this->createShopWithListing('Verified Active Shop', 12.9720, 77.5950, $product, 32);

        $response = $this->getJson('/api/search?q=Paracetamol&lat=12.9716&lng=77.5946&radius=5');

        $response->assertOk()
            ->assertJsonCount(1, 'data.0.shops')
            ->assertJsonPath('data.0.shops.0.shop_id', $activeShop->id);
    }

    public function test_out_of_stock_listing_hidden_when_in_stock_is_1(): void
    {
        $cat = Category::create(['name' => 'Electronics', 'slug' => 'electronics']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'USB-C Cable',
            'slug' => 'usb-c-cable',
            'unit' => '1m',
            'is_active' => true,
            'is_verified' => true,
        ]));

        $inStockShop = $this->createShopWithListing('InStock Hub', 12.9720, 77.5950, $product, 500, 'none', 0, 'in_stock');
        $this->createShopWithListing('OutOfStock Hub', 12.9721, 77.5951, $product, 400, 'none', 0, 'out_of_stock');

        $this->getJson('/api/search?q=USB-C&lat=12.9716&lng=77.5946&in_stock=1')
            ->assertOk()
            ->assertJsonCount(1, 'data.0.shops')
            ->assertJsonPath('data.0.shops.0.shop_id', $inStockShop->id);

        $this->getJson('/api/search?q=USB-C&lat=12.9716&lng=77.5946&in_stock=0')
            ->assertOk()
            ->assertJsonCount(2, 'data.0.shops');
    }

    public function test_sort_by_price_and_distance_and_badges(): void
    {
        $cat = Category::create(['name' => 'Snacks', 'slug' => 'snacks']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Maggi Noodles',
            'slug' => 'maggi-noodles',
            'unit' => '280g',
            'is_active' => true,
            'is_verified' => true,
        ]));

        // Closer but more expensive (~0.11 km)
        $closeExpensive = $this->createShopWithListing('Close Store', 12.9726, 77.5946, $product, 70);
        // Farther but cheaper (~2.22 km)
        $farCheap = $this->createShopWithListing('Cheap Store', 12.9916, 77.5946, $product, 55);

        $byPrice = $this->getJson('/api/search?q=Maggi&lat=12.9716&lng=77.5946&sort=price');
        $byPrice->assertOk()
            ->assertJsonPath('data.0.shops.0.shop_id', $farCheap->id)
            ->assertJsonPath('data.0.shops.1.shop_id', $closeExpensive->id);
        $this->assertContains('cheapest', $byPrice->json('data.0.shops.0.badges'));
        $this->assertContains('nearest', $byPrice->json('data.0.shops.1.badges'));

        $byDistance = $this->getJson('/api/search?q=Maggi&lat=12.9716&lng=77.5946&sort=distance');
        $byDistance->assertOk()
            ->assertJsonPath('data.0.shops.0.shop_id', $closeExpensive->id)
            ->assertJsonPath('data.0.shops.1.shop_id', $farCheap->id);
    }

    public function test_not_found_returns_suggestions_and_expanded_radius(): void
    {
        $cat = Category::create(['name' => 'Dairy', 'slug' => 'dairy-2']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Amul Cheese',
            'slug' => 'amul-cheese',
            'unit' => '200g',
            'is_active' => true,
            'is_verified' => true,
        ]));

        // ~12.2 km away (outside 5 km, inside 15 km)
        $this->createShopWithListing('Distant Cheese Store', 13.0816, 77.5946, $product, 140);

        $response = $this->getJson('/api/search?q=Amul+Cheese&lat=12.9716&lng=77.5946&radius=5');

        $response->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('suggestions.expanded_radius_km', 15)
            ->assertJsonCount(1, 'suggestions.expanded_results');
    }

    public function test_meilisearch_down_falls_back_to_mysql_search(): void
    {
        $cat = Category::create(['name' => 'Beverages', 'slug' => 'beverages']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Tata Tea Gold',
            'slug' => 'tata-tea-gold',
            'unit' => '500g',
            'is_active' => true,
            'is_verified' => true,
        ]));

        $shop = $this->createShopWithListing('Tea Corner', 12.9720, 77.5950, $product, 240);

        // Point Scout to Meilisearch on an unreachable port
        Config::set('scout.driver', 'meilisearch');
        Config::set('scout.meilisearch.host', 'http://127.0.0.1:19999');

        $response = $this->getJson('/api/search?q=Tata+Tea&lat=12.9716&lng=77.5946&radius=5');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.shops.0.shop_id', $shop->id);
    }

    public function test_markers_product_shops_nearby_shops_suggest_categories_and_brands(): void
    {
        $cat = Category::create(['name' => 'Root Cat', 'slug' => 'root-cat']);
        $brand = Brand::create(['name' => 'TestBrand', 'slug' => 'test-brand']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'brand_id' => $brand->id,
            'name' => 'Test Item Alpha',
            'slug' => 'test-item-alpha',
            'unit' => '100g',
            'is_active' => true,
            'is_verified' => true,
        ]));

        $shop = $this->createShopWithListing('Alpha Shop', 12.9720, 77.5950, $product, 100);

        $this->getJson("/api/map/markers?product_id={$product->id}&lat=12.9716&lng=77.5946&radius=5")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data' => [['shop_id', 'name', 'lat', 'lng', 'price', 'discounted_price', 'stock_status', 'distance_km', 'is_open_now']]]);

        $this->getJson("/api/products/{$product->id}/shops?lat=12.9716&lng=77.5946&radius=5")
            ->assertOk()
            ->assertJsonPath('summary.shop_count', 1);

        $this->getJson('/api/shops/nearby?lat=12.9716&lng=77.5946&radius=5')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/shops/{$shop->id}")
            ->assertOk()
            ->assertJsonPath('shop.id', $shop->id);

        $this->getJson("/api/shops/{$shop->id}/listings")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/search/suggest?q=Test+Item')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/categories')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/brands')->assertOk()->assertJsonCount(1, 'data');
    }
}
