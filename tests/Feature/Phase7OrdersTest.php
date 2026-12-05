<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase7OrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_single_shop_rule_supports_ordering_check_and_stock_deduction_and_restoration(): void
    {
        $cat = Category::create(['name' => 'Dairy', 'slug' => 'dairy']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Amul Butter',
            'slug' => 'amul-butter-500g',
            'is_active' => true,
            'is_verified' => true,
        ]));

        $customer = User::create([
            'name' => 'Customer',
            'email' => 'cust@nearbi.com',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $sk1 = User::create(['name' => 'SK1', 'email' => 'sk1@nearbi.com', 'password' => 'password', 'role' => 'shopkeeper']);
        $shopOrderable = Shop::create([
            'user_id' => $sk1->id,
            'name' => 'Orderable Store',
            'slug' => 'orderable-store',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'supports_ordering' => true,
        ]);
        $listing1 = ShopListing::create([
            'shop_id' => $shopOrderable->id,
            'product_id' => $product->id,
            'price' => 280,
            'discount_type' => 'flat',
            'discount_value' => 10,
            'stock_quantity' => 10,
            'stock_status' => 'in_stock',
        ]);

        $sk2 = User::create(['name' => 'SK2', 'email' => 'sk2@nearbi.com', 'password' => 'password', 'role' => 'shopkeeper']);
        $shopBrowseOnly = Shop::create([
            'user_id' => $sk2->id,
            'name' => 'Browse Only Store',
            'slug' => 'browse-only',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'supports_ordering' => false,
        ]);
        $listingBrowse = ShopListing::create([
            'shop_id' => $shopBrowseOnly->id,
            'product_id' => $product->id,
            'price' => 260,
            'stock_quantity' => 10,
            'stock_status' => 'in_stock',
        ]);

        $sk3 = User::create(['name' => 'SK3', 'email' => 'sk3@nearbi.com', 'password' => 'password', 'role' => 'shopkeeper']);
        $shopOrderable2 = Shop::create([
            'user_id' => $sk3->id,
            'name' => 'Orderable Store 2',
            'slug' => 'orderable-store-2',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'supports_ordering' => true,
        ]);
        $listing2 = ShopListing::create([
            'shop_id' => $shopOrderable2->id,
            'product_id' => $product->id,
            'price' => 275,
            'stock_quantity' => 10,
            'stock_status' => 'in_stock',
        ]);

        // Browse-only shop cannot be added to cart
        $this->actingAs($customer)
            ->postJson('/api/customer/cart', ['shop_listing_id' => $listingBrowse->id, 'quantity' => 1])
            ->assertStatus(422);

        // Add from shopOrderable
        $this->actingAs($customer)
            ->postJson('/api/customer/cart', ['shop_listing_id' => $listing1->id, 'quantity' => 3])
            ->assertCreated();

        // Adding from a different shop is rejected
        $this->actingAs($customer)
            ->postJson('/api/customer/cart', ['shop_listing_id' => $listing2->id, 'quantity' => 1])
            ->assertStatus(422);

        // Place order -> deducts stock (10 - 3 = 7) and snapshots price (270)
        $orderRes = $this->actingAs($customer)
            ->postJson('/api/customer/orders', ['type' => 'pickup'])
            ->assertCreated()
            ->assertJsonPath('order.total_amount', 810)
            ->assertJsonPath('order.items.0.unit_price', 270);

        $orderId = $orderRes->json('order.id');
        $this->assertEquals(7, $listing1->fresh()->stock_quantity);

        // Shopkeeper received DB notification
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $sk1->id,
        ]);

        // Customer cancels pending order -> restores stock (7 + 3 = 10)
        $this->actingAs($customer)
            ->deleteJson("/api/customer/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('order.status', 'cancelled');

        $this->assertEquals(10, $listing1->fresh()->stock_quantity);

        // Place another order and test shopkeeper status transition + reject restoration
        $this->actingAs($customer)
            ->postJson('/api/customer/cart', ['shop_listing_id' => $listing1->id, 'quantity' => 2])
            ->assertCreated();

        $order2Id = $this->actingAs($customer)
            ->postJson('/api/customer/orders', ['type' => 'pickup'])
            ->assertCreated()
            ->json('order.id');

        $this->assertEquals(8, $listing1->fresh()->stock_quantity);

        $this->actingAs($sk1)
            ->patchJson("/api/shopkeeper/orders/{$order2Id}/status", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('order.status', 'confirmed');

        $this->actingAs($sk1)
            ->patchJson("/api/shopkeeper/orders/{$order2Id}/reject", ['reason' => 'Shop closing early'])
            ->assertOk()
            ->assertJsonPath('order.status', 'rejected');

        $this->assertEquals(10, $listing1->fresh()->stock_quantity);
    }
}
