<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1ModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_expected_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals(8, Category::whereNull('parent_id')->count());
        $this->assertGreaterThanOrEqual(20, Brand::count());
        $this->assertGreaterThanOrEqual(55, Product::count());
        $this->assertEquals(6, Shop::activeAndVerified()->count());
        $this->assertDatabaseHas('users', [
            'email' => 'admin@nearbi.com',
            'role' => 'admin',
        ]);

        // Verify each shop has 15-30 listings
        foreach (Shop::all() as $shop) {
            $count = $shop->listings()->count();
            $this->assertGreaterThanOrEqual(15, $count);
            $this->assertLessThanOrEqual(30, $count);
        }
    }

    public function test_shop_within_radius_and_accessors(): void
    {
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@test.com',
            'password' => 'password',
            'role' => 'shopkeeper',
        ]);

        // Center: 12.9716, 77.5946
        // ~1.11 km north: 12.9816, 77.5946
        $nearShop = Shop::create([
            'user_id' => $owner->id,
            'name' => 'Near Shop',
            'slug' => 'near-shop',
            'latitude' => 12.9816,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
            'opening_time' => '09:00:00',
            'closing_time' => '21:00:00',
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
        ]);

        $owner2 = User::create([
            'name' => 'Owner 2',
            'email' => 'owner2@test.com',
            'password' => 'password',
            'role' => 'shopkeeper',
        ]);

        // ~11.1 km north: 13.0716, 77.5946
        $farShop = Shop::create([
            'user_id' => $owner2->id,
            'name' => 'Far Shop',
            'slug' => 'far-shop',
            'latitude' => 13.0716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $results = Shop::activeAndVerified()
            ->withinRadius(12.9716, 77.5946, 5.0)
            ->get();

        $this->assertCount(1, $results);
        $this->assertEquals($nearShop->id, $results->first()->id);
        $this->assertEqualsWithDelta(1.11, (float) $results->first()->distance_km, 0.05);

        $this->assertStringContainsString('12.9816,77.5946', $nearShop->directions_url);
        $this->assertStringContainsString('https://www.google.com/maps/dir/?api=1&destination=', $nearShop->directions_url);
        $this->assertStringContainsString('https://www.google.com/maps/search/?api=1&query=', $nearShop->map_url);

        Carbon::setTestNow(Carbon::create(2026, 12, 5, 14, 0, 0, config('app.timezone')));
        $this->assertTrue($nearShop->is_open_now);

        Carbon::setTestNow(Carbon::create(2026, 12, 5, 23, 0, 0, config('app.timezone')));
        $this->assertFalse($nearShop->is_open_now);
        Carbon::setTestNow();
    }

    public function test_shop_listing_discounted_price_accessor(): void
    {
        $category = Category::create(['name' => 'Cat', 'slug' => 'cat']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $category->id,
            'name' => 'Test Product',
            'slug' => 'test-product',
        ]));
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner3@test.com',
            'password' => 'password',
            'role' => 'shopkeeper',
        ]);
        $shop = Shop::create([
            'user_id' => $owner->id,
            'name' => 'Shop',
            'slug' => 'shop-discount',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
        ]);

        $listingPercent = ShopListing::create([
            'shop_id' => $shop->id,
            'product_id' => $product->id,
            'price' => 200,
            'discount_type' => 'percent',
            'discount_value' => 15,
            'stock_quantity' => 10,
        ]);

        $this->assertEquals(170.0, $listingPercent->discounted_price);
        $this->assertEquals('15% off', $listingPercent->discount_label);

        $listingPercent->update(['discount_type' => 'flat', 'discount_value' => 35]);
        $listingPercent->refresh();
        $this->assertEquals(165.0, $listingPercent->discounted_price);
        $this->assertEquals('₹35 off', $listingPercent->discount_label);
    }
}
