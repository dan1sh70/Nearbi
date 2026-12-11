<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ShopkeeperAndWebPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_landing_page_and_admin_orders_and_edits(): void
    {
        $this->get('/')->assertOk()->assertSee('Top Deals Nearby')->assertSee('Popular Products Near You');
        $this->get('/search?q=Amul')->assertOk()->assertSee('nearbi-map');
        $this->get('/my-orders')->assertOk()->assertSee('My pickups');
        $this->get('/profile')->assertOk()->assertSee('Account settings');

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@nearbi.com',
            'password' => Hash::make('Admin@1234'),
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Customer',
            'email' => 'cust@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'customer',
        ]);

        $sk = User::create([
            'name' => 'Shopkeeper',
            'email' => 'sk@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'shopkeeper',
        ]);

        $shop = Shop::create([
            'user_id' => $sk->id,
            'name' => 'Test Mart',
            'slug' => 'test-mart',
            'city' => 'Bengaluru',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $cat = Category::create(['name' => 'Dairy', 'slug' => 'dairy']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Old Milk Name',
            'slug' => 'old-milk',
            'is_verified' => true,
        ]));

        $order = Order::create([
            'order_number' => 'NRB-TEST0001',
            'customer_id' => $customer->id,
            'shop_id' => $shop->id,
            'status' => 'pending',
            'type' => 'pickup',
            'subtotal' => 100,
            'total_amount' => 100,
        ]);

        // Admin API orders
        $this->actingAs($admin)->getJson('/api/admin/orders')
            ->assertOk()
            ->assertJsonPath('data.0.order_number', 'NRB-TEST0001');

        // Admin Web shop detail & orders
        $this->actingAs($admin)->get("/admin/shops/{$shop->id}")->assertOk()->assertSee('Test Mart')->assertSee('admin-shop-map');
        $this->actingAs($admin)->get('/admin/orders')->assertOk()->assertSee('NRB-TEST0001');
        $this->actingAs($admin)->get("/admin/orders/{$order->id}")->assertOk()->assertSee('NRB-TEST0001');

        // Admin Web product update
        $this->actingAs($admin)->put("/admin/products/{$product->id}", [
            'category_id' => $cat->id,
            'name' => 'Fresh Toned Milk',
            'unit' => '1L',
        ])->assertRedirect();
        $this->assertEquals('Fresh Toned Milk', $product->fresh()->name);

        // Customer Web product detail & shop detail with Leaflet maps
        $this->get("/products/{$product->id}")->assertOk()->assertSee('Fresh Toned Milk')->assertSee('product-mini-map');
        $this->get("/shops/{$shop->id}")->assertOk()->assertSee('Test Mart')->assertSee('shop-detail-map');

        // Admin Web delete deletable user
        $extra = User::create([
            'name' => 'Delete Me',
            'email' => 'del@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'customer',
        ]);
        $this->actingAs($admin)->delete("/admin/users/{$extra->id}")->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $extra->id]);
    }

    public function test_shopkeeper_web_portal_login_shop_listings_and_orders(): void
    {
        $this->get('/shopkeeper')->assertRedirect('/shopkeeper/login');

        $sk = User::create([
            'name' => 'Portal SK',
            'email' => 'portal.sk@nearbi.com',
            'password' => Hash::make('Shop@1234'),
            'role' => 'shopkeeper',
        ]);

        $this->post('/shopkeeper/login', [
            'email' => 'portal.sk@nearbi.com',
            'password' => 'Shop@1234',
        ])->assertRedirect('/shopkeeper');

        $this->actingAs($sk)->get('/shopkeeper')->assertOk()->assertSee('shop-picker-map');

        $this->actingAs($sk)->post('/shopkeeper/shop', [
            'name' => 'Portal Store',
            'phone' => '+919800000011',
            'address' => '100 Feet Road',
            'city' => 'Bengaluru',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'supports_ordering' => 1,
        ])->assertRedirect();

        $shop = $sk->shop()->firstOrFail();
        $shop->update(['is_verified' => true, 'is_active' => true, 'verification_status' => 'approved']);
        $sk->refresh();

        $cat = Category::create(['name' => 'Snacks', 'slug' => 'snacks']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Maggi Noodles',
            'slug' => 'maggi-noodles',
            'is_verified' => true,
        ]));

        $this->actingAs($sk)->post('/shopkeeper/listings', [
            'product_id' => $product->id,
            'price' => 56,
            'discount_type' => 'none',
            'discount_value' => 0,
            'stock_quantity' => 20,
        ])->assertRedirect();

        $listing = ShopListing::where('shop_id', $shop->id)->firstOrFail();
        $this->actingAs($sk)->patch("/shopkeeper/listings/{$listing->id}/confirm")->assertRedirect();
        $this->actingAs($sk)->get('/shopkeeper/listings')->assertOk()->assertSee('Maggi Noodles');

        $customer = User::create([
            'name' => 'Cust',
            'email' => 'c2@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'customer',
        ]);
        $order = Order::create([
            'order_number' => 'NRB-SK001',
            'customer_id' => $customer->id,
            'shop_id' => $shop->id,
            'status' => 'pending',
            'type' => 'pickup',
            'subtotal' => 56,
            'total_amount' => 56,
        ]);

        $this->actingAs($sk)->get('/shopkeeper/orders')->assertOk()->assertSee('NRB-SK001');
        $this->actingAs($sk)->patch("/shopkeeper/orders/{$order->id}/status", ['status' => 'confirmed'])->assertRedirect();
        $this->assertEquals('confirmed', $order->fresh()->status);
    }

    public function test_shop_detail_page_shows_products_and_allows_customer_rating(): void
    {
        $sk = User::create([
            'name' => 'Shop Owner',
            'email' => 'owner-rate@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'shopkeeper',
        ]);
        $shop = Shop::create([
            'user_id' => $sk->id,
            'name' => 'Koramangala Fresh Mart',
            'slug' => 'koramangala-fresh-mart',
            'address' => '80 Feet Road',
            'city' => 'Bengaluru',
            'latitude' => 12.9352,
            'longitude' => 77.6245,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);
        $cat = Category::create(['name' => 'Dairy', 'slug' => 'dairy-rate']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Fresh Paneer 200g',
            'slug' => 'fresh-paneer-200g',
            'is_verified' => true,
            'is_active' => true,
        ]));
        ShopListing::create([
            'shop_id' => $shop->id,
            'product_id' => $product->id,
            'price' => 95,
            'discount_type' => 'none',
            'discount_value' => 0,
            'stock_quantity' => 10,
            'stock_status' => 'in_stock',
            'is_active' => true,
        ]);

        $this->get("/shops/{$shop->id}")
            ->assertOk()
            ->assertSee('Koramangala Fresh Mart')
            ->assertSee('Fresh Paneer 200g')
            ->assertSee('Rate Koramangala Fresh Mart');

        $this->post("/shops/{$shop->id}/rate", [
            'rating' => 5,
            'reviewer_name' => 'Riya Verma',
            'comment' => 'Great fresh stock and fast billing!',
        ])->assertRedirect("/shops/{$shop->slug}");

        $this->assertDatabaseHas('shop_ratings', [
            'shop_id' => $shop->id,
            'reviewer_name' => 'Riya Verma',
            'rating' => 5,
        ]);

        $this->get("/shops/{$shop->id}")
            ->assertOk()
            ->assertSee('5.0')
            ->assertSee('Riya Verma')
            ->assertSee('Great fresh stock and fast billing!');
    }

    public function test_constant_location_and_radius_persists_across_platform(): void
    {
        $response = $this->postJson('/location', [
            'lat' => 12.9784,
            'lng' => 77.6408,
            'label' => 'Indiranagar',
            'radius' => 12,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.label', 'Indiranagar')
            ->assertJsonPath('data.radius', 12);

        $this->get('/search')
            ->assertOk()
            ->assertSee('12.9784')
            ->assertSee('77.6408');
    }

    public function test_shopkeeper_login_shows_creds_and_registration_creates_pending_shop(): void
    {
        $this->get('/shopkeeper/login')
            ->assertOk()
            ->assertSee('sharma.store@nearbi.com')
            ->assertSee('Shop@1234')
            ->assertSee('/shopkeeper/register');

        $this->get('/shopkeeper/register')
            ->assertOk()
            ->assertSee('Register Your Store on Nearbi');

        $this->post('/shopkeeper/register', [
            'name' => 'Vikram Patel',
            'email' => 'vikram.shop@nearbi.com',
            'phone' => '+91 98111 22233',
            'password' => 'Seller@123',
            'password_confirmation' => 'Seller@123',
            'shop_name' => 'Vikram Supermart',
            'city' => 'Bengaluru',
            'address' => '12 MG Road',
            'latitude' => 12.975,
            'longitude' => 77.605,
        ])->assertRedirect('/shopkeeper');

        $this->assertDatabaseHas('users', [
            'email' => 'vikram.shop@nearbi.com',
            'role' => 'shopkeeper',
        ]);

        $this->assertDatabaseHas('shops', [
            'name' => 'Vikram Supermart',
            'verification_status' => 'pending',
            'is_verified' => false,
        ]);
    }

    public function test_slug_urls_and_admin_utm_setup_and_click_tracking(): void
    {
        $sk = User::create([
            'name' => 'Slug Owner',
            'email' => 'slug-owner@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'shopkeeper',
        ]);
        $shop = Shop::create([
            'user_id' => $sk->id,
            'name' => 'Indiranagar Organic Store',
            'slug' => 'indiranagar-organic-store',
            'address' => '100 Feet Rd',
            'city' => 'Bengaluru',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);
        $cat = Category::create(['name' => 'Organic', 'slug' => 'organic-slug']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Organic Honey 250g',
            'slug' => 'organic-honey-250g',
            'is_verified' => true,
            'is_active' => true,
        ]));

        $this->assertStringEndsWith('/products/organic-honey-250g', route('web.product', $product));
        $this->assertStringEndsWith('/shops/indiranagar-organic-store', route('web.shop', $shop));

        $this->get('/products/organic-honey-250g')->assertOk()->assertSee('Organic Honey 250g');
        $this->get('/shops/indiranagar-organic-store')->assertOk()->assertSee('Indiranagar Organic Store');

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'utm-admin@nearbi.com',
            'password' => Hash::make('Admin@1234'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->get('/admin/utm')->assertOk()->assertSee('UTM Setup');

        $this->actingAs($admin)->post('/admin/utm', [
            'name' => 'Instagram Honey Launch',
            'destination_path' => '/products/organic-honey-250g',
            'utm_source' => 'instagram',
            'utm_medium' => 'social',
            'utm_campaign' => 'honey_launch',
        ])->assertRedirect();

        $utm = \App\Models\UtmLink::where('utm_campaign', 'honey_launch')->firstOrFail();
        $this->assertEquals(0, $utm->clicks);

        $this->get('/products/organic-honey-250g?utm_source=instagram&utm_medium=social&utm_campaign=honey_launch')
            ->assertOk();

        $this->assertEquals(1, $utm->fresh()->clicks);
    }

    public function test_product_views_and_store_views_analytics_track_and_render(): void
    {
        $sk = User::create([
            'name' => 'Analytics Owner',
            'email' => 'analytics-owner@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'shopkeeper',
        ]);
        $shop = Shop::create([
            'user_id' => $sk->id,
            'name' => 'HSR Corner Store',
            'slug' => 'hsr-corner-store',
            'address' => '27th Main Rd',
            'city' => 'Bengaluru',
            'latitude' => 12.9121,
            'longitude' => 77.6446,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);
        $cat = Category::create(['name' => 'Beverages', 'slug' => 'beverages-views']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Filter Coffee 200g',
            'slug' => 'filter-coffee-200g',
            'is_verified' => true,
            'is_active' => true,
        ]));
        ShopListing::create([
            'shop_id' => $shop->id,
            'product_id' => $product->id,
            'price' => 180,
            'discount_type' => 'none',
            'discount_value' => 0,
            'stock_quantity' => 12,
            'stock_status' => 'in_stock',
            'is_active' => true,
        ]);

        $this->get('/products/filter-coffee-200g')->assertOk();
        $this->get('/products/filter-coffee-200g')->assertOk();
        $this->get('/shops/hsr-corner-store')->assertOk();

        $this->assertEquals(2, $product->fresh()->views_count);
        $this->assertEquals(1, $shop->fresh()->views_count);

        $this->actingAs($sk)
            ->get('/shopkeeper')
            ->assertOk()
            ->assertSee('Store views')
            ->assertSee('Product views')
            ->assertSee('Filter Coffee 200g')
            ->assertSee('storeAnalyticsChart')
            ->assertSee('Share Shop Link')
            ->assertSee('/shops/hsr-corner-store')
            ->assertSee('A nearby shopper visited your online store');

        $this->assertEquals(1, $sk->unreadNotifications()->count());

        $this->actingAs($sk)
            ->post('/shopkeeper/notifications/read')
            ->assertRedirect();

        $this->assertEquals(0, $sk->fresh()->unreadNotifications()->count());

        $this->get('/shops/hsr-corner-store')
            ->assertOk()
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:description"', false)
            ->assertSee('property="og:url"', false)
            ->assertSee('property="og:image"', false);

        $admin = User::create([
            'name' => 'Views Admin',
            'email' => 'views-admin@nearbi.com',
            'password' => Hash::make('Admin@1234'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Store Views')
            ->assertSee('Product Views')
            ->assertSee('HSR Corner Store');
    }

    public function test_shopkeeper_can_create_ads_and_track_clicks_and_store_visits(): void
    {
        $sk = User::create([
            'name' => 'Ad Shopkeeper',
            'email' => 'ad-owner@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'shopkeeper',
        ]);
        $shop = Shop::create([
            'user_id' => $sk->id,
            'name' => 'Ad Express Mart',
            'slug' => 'ad-express-mart',
            'address' => '1st Cross',
            'city' => 'Bengaluru',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
            'views_count' => 14,
        ]);

        $this->actingAs($sk)
            ->get('/shopkeeper/ads')
            ->assertOk()
            ->assertSee('Shop Ads & Click Analytics')
            ->assertSee('Total Ad Clicks')
            ->assertSee('Store Visits')
            ->assertSee('14');

        $this->actingAs($sk)->post('/shopkeeper/ads', [
            'title' => 'Weekend Dairy Offer',
            'subtitle' => 'Flat 20% off today',
            'placement' => 'right',
            'destination_type' => 'whatsapp',
            'destination_value' => '919876543210',
            'whatsapp_message' => 'Hi Nearbi',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'target_location' => 'Bengaluru',
            'target_age_group' => '25-34',
            'target_religion' => 'all',
            'image' => \Illuminate\Http\UploadedFile::fake()->image('offer.jpg', 600, 800),
        ])->assertRedirect();

        $ad = \App\Models\Ad::where('shop_id', $shop->id)->firstOrFail();
        $this->assertEquals(0, $ad->clicks);
        $this->assertEquals('whatsapp', $ad->destination_type);
        $this->assertEquals('https://wa.me/919876543210?text=Hi%20Nearbi', $ad->target_url);
        $this->assertEquals('25-34', $ad->target_age_group);
        $this->assertStringStartsWith('/storage/ads/', $ad->image_url);

        $this->get("/ads/{$ad->id}/visit")->assertRedirect('https://wa.me/919876543210?text=Hi%20Nearbi');
        $this->assertEquals(1, $ad->fresh()->clicks);
    }

    public function test_shopkeeper_barcode_scanner_lookup_settings_and_draft_publish_flow(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            'in.openfoodfacts.org/*' => \Illuminate\Support\Facades\Http::response(['status' => 0], 200),
            'world.openfoodfacts.org/*' => \Illuminate\Support\Facades\Http::response([
                'status' => 1,
                'product' => [
                    'product_name' => 'Nutella Hazelnut Spread',
                    'brands' => 'Ferrero',
                    'quantity' => '350 g',
                    'categories' => 'Spreads',
                    'generic_name' => 'Cocoa hazelnut spread',
                    'image_front_url' => 'https://images.openfoodfacts.org/nutella.jpg',
                ],
            ], 200),
            '*' => \Illuminate\Support\Facades\Http::response(['status' => 0], 404),
        ]);

        $sk = User::create([
            'name' => 'Barcode Shopkeeper',
            'email' => 'barcode-owner@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'shopkeeper',
        ]);
        $shop = Shop::create([
            'user_id' => $sk->id,
            'name' => 'QuickScan Mart',
            'slug' => 'quickscan-mart',
            'address' => '12th Main',
            'city' => 'Bengaluru',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);
        Category::create(['name' => 'Grocery', 'slug' => 'grocery-barcode', 'is_active' => true]);

        $this->actingAs($sk)
            ->postJson('/shopkeeper/listings/barcode-lookup', ['barcode' => '3017620422003'])
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('name', 'Nutella Hazelnut Spread')
            ->assertJsonPath('brand', 'Ferrero')
            ->assertJsonPath('image', 'https://images.openfoodfacts.org/nutella.jpg');

        $this->actingAs($sk)
            ->patch('/shopkeeper/listings/barcode-settings', ['barcode_pricing_mode' => 'later'])
            ->assertRedirect();
        $this->assertEquals('later', $shop->fresh()->barcode_pricing_mode);

        $this->actingAs($sk)->post('/shopkeeper/listings/barcode-save', [
            'barcode' => '3017620422003',
            'name' => 'Nutella Hazelnut Spread',
            'brand' => 'Ferrero',
            'category' => 'Spreads',
            'unit' => '350 g',
            'description' => 'Cocoa hazelnut spread',
            'image' => 'https://images.openfoodfacts.org/nutella.jpg',
            'stock_quantity' => 8,
        ])->assertRedirect();

        $listing = ShopListing::where('shop_id', $shop->id)->firstOrFail();
        $this->assertEquals('Spreads', $listing->product->category->name);
        $this->assertTrue($listing->is_draft);
        $this->assertFalse($listing->is_active);

        $this->actingAs($sk)
            ->patch("/shopkeeper/listings/{$listing->id}/publish", ['price' => 349])
            ->assertRedirect();

        $listing->refresh();
        $this->assertFalse($listing->is_draft);
        $this->assertTrue($listing->is_active);
        $this->assertEquals(349.0, $listing->price);

        $this->actingAs($sk)
            ->get('/shopkeeper/upload')
            ->assertOk()
            ->assertSee('Bulk Product Upload')
            ->assertSee('lg:h-screen lg:overflow-hidden');

        $this->actingAs($sk)
            ->delete("/shopkeeper/listings/{$listing->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('shop_listings', ['id' => $listing->id]);

        // Manual product upload without a barcode + keyup dropdowns present on listings page
        $this->actingAs($sk)
            ->get('/shopkeeper/listings?status=all')
            ->assertOk()
            ->assertSee('Add Without Barcode')
            ->assertSee('filteredSuggestions');

        $this->actingAs($sk)->post('/shopkeeper/listings/barcode-save', [
            'barcode' => '',
            'name' => 'Handmade Honey Jar',
            'brand' => 'Local Apiary',
            'category' => 'Spreads',
            'unit' => '500g',
            'description' => 'Raw forest honey without barcode',
            'price' => 420,
            'stock_quantity' => 15,
        ])->assertRedirect();

        $manualProduct = Product::where('name', 'Handmade Honey Jar')->firstOrFail();
        $this->assertNull($manualProduct->barcode);
        $this->assertDatabaseHas('shop_listings', [
            'shop_id' => $shop->id,
            'product_id' => $manualProduct->id,
            'price' => 420,
            'is_draft' => false,
        ]);
    }

    public function test_shopkeeper_subscribe_page_and_competitor_price_comparison(): void
    {
        $sk1 = User::factory()->create(['role' => 'shopkeeper']);
        $sk2 = User::factory()->create(['role' => 'shopkeeper']);

        $shop1 = Shop::create([
            'user_id' => $sk1->id,
            'name' => 'Alpha Mart',
            'address' => '1 Main St',
            'city' => 'Bengaluru',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $shop2 = Shop::create([
            'user_id' => $sk2->id,
            'name' => 'Beta Bazaar',
            'address' => '2 Main St',
            'city' => 'Bengaluru',
            'latitude' => 12.9750,
            'longitude' => 77.5980,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $cat = Category::first() ?? Category::create(['name' => 'Groceries', 'slug' => 'groceries', 'is_active' => true]);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Organic Basmati Rice',
            'unit' => '1 kg',
            'is_active' => true,
            'is_verified' => true,
        ]));

        ShopListing::create([
            'shop_id' => $shop1->id,
            'product_id' => $product->id,
            'price' => 160,
            'discount_type' => 'none',
            'discount_value' => 0,
            'stock_quantity' => 10,
            'stock_status' => 'in_stock',
            'is_active' => true,
            'is_draft' => false,
        ]);

        ShopListing::create([
            'shop_id' => $shop2->id,
            'product_id' => $product->id,
            'price' => 135,
            'discount_type' => 'none',
            'discount_value' => 0,
            'stock_quantity' => 20,
            'stock_status' => 'in_stock',
            'is_active' => true,
            'is_draft' => false,
        ]);

        // Before subscribing, competitor prices are locked behind subscription plans
        $this->actingAs($sk1)
            ->get('/shopkeeper/subscribe')
            ->assertOk()
            ->assertSee('Subscription Required')
            ->assertSee('Subscribe Monthly')
            ->assertDontSee('Beta Bazaar');

        // Activate monthly subscription
        $this->actingAs($sk1)
            ->post('/shopkeeper/subscribe', ['plan' => 'monthly'])
            ->assertRedirect('/shopkeeper/subscribe');

        $this->assertTrue($shop1->fresh()->hasActivePriceCompareSubscription());

        // After subscribing, competitor prices and difference vs lowest are visible
        $this->actingAs($sk1)
            ->get('/shopkeeper/subscribe')
            ->assertOk()
            ->assertSee('Organic Basmati Rice')
            ->assertSee('Beta Bazaar')
            ->assertSee('135.00')
            ->assertSee('+₹25.00 higher');

        // Cancel subscription
        $this->actingAs($sk1)
            ->post('/shopkeeper/subscribe/cancel')
            ->assertRedirect('/shopkeeper/subscribe');

        $this->assertFalse($shop1->fresh()->hasActivePriceCompareSubscription());
    }

    public function test_public_categories_page_and_mobile_bottom_nav(): void
    {
        $cat = Category::firstOrCreate(
            ['slug' => 'groceries-staples'],
            ['name' => 'Groceries & Staples', 'is_active' => true, 'sort_order' => 1]
        );

        $this->get('/')
            ->assertOk()
            ->assertSee('id="mobile-bottom-nav"', false)
            ->assertSee('/categories', false)
            ->assertSee('View All')
            ->assertSee('Categories');

        $this->get('/categories')
            ->assertOk()
            ->assertSee('All Categories')
            ->assertSee($cat->name);
    }
}
