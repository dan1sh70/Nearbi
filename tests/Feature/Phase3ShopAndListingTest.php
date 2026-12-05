<?php

namespace Tests\Feature;

use App\Events\ShopStatusChanged;
use App\Jobs\SyncProductToSearch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class Phase3ShopAndListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_shopkeeper_creates_shop_blocked_until_admin_approves_then_manages_listings(): void
    {
        Queue::fake();
        Event::fake([ShopStatusChanged::class]);

        $category = Category::create(['name' => 'Dairy', 'slug' => 'dairy']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $category->id,
            'name' => 'Amul Butter',
            'slug' => 'amul-butter-500g',
            'unit' => '500g',
            'is_active' => true,
            'is_verified' => true,
        ]));

        $shopkeeper = User::create([
            'name' => 'Shopkeeper One',
            'email' => 'sk1@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'shopkeeper',
        ]);

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@nearbi.com',
            'password' => Hash::make('Admin@1234'),
            'role' => 'admin',
        ]);

        // Create shop -> starts pending & inactive
        $createRes = $this->actingAs($shopkeeper)
            ->postJson('/api/shopkeeper/shop', [
                'name' => 'Corner Mart',
                'phone' => '+919876543210',
                'address' => '10 MG Road',
                'city' => 'Bengaluru',
                'latitude' => 12.9716,
                'longitude' => 77.5946,
            ]);

        $createRes->assertCreated()
            ->assertJsonPath('shop.verification_status', 'pending')
            ->assertJsonPath('shop.is_verified', false)
            ->assertJsonPath('shop.is_active', false);

        $shopId = $createRes->json('shop.id');

        // Cannot create a second shop
        $this->actingAs($shopkeeper)
            ->postJson('/api/shopkeeper/shop', [
                'name' => 'Second Mart',
                'phone' => '+919876543210',
                'address' => '12 MG Road',
                'city' => 'Bengaluru',
                'latitude' => 12.9716,
                'longitude' => 77.5946,
            ])->assertStatus(422);

        // Listing route is blocked while unverified
        $this->actingAs($shopkeeper)
            ->postJson('/api/shopkeeper/listings', [
                'product_id' => $product->id,
                'price' => 280,
                'stock_quantity' => 10,
            ])->assertForbidden();

        // Update hours
        $this->actingAs($shopkeeper)
            ->patchJson('/api/shopkeeper/shop/hours', [
                'opening_time' => '08:00',
                'closing_time' => '22:00',
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
            ])->assertOk();

        // Admin lists pending shops and approves
        $this->actingAs($admin)
            ->getJson('/api/admin/shops?status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin)
            ->patchJson("/api/admin/shops/{$shopId}/approve")
            ->assertOk()
            ->assertJsonPath('shop.is_verified', true)
            ->assertJsonPath('shop.is_active', true);

        Event::assertDispatched(ShopStatusChanged::class, function ($e) use ($shopId) {
            return $e->shop->id === $shopId && $e->status === 'approved';
        });

        $shopkeeper->refresh();

        // Now shopkeeper can create a listing
        $listingRes = $this->actingAs($shopkeeper)
            ->postJson('/api/shopkeeper/listings', [
                'product_id' => $product->id,
                'price' => 280,
                'discount_type' => 'percent',
                'discount_value' => 10,
                'stock_quantity' => 15,
            ]);

        $listingRes->assertCreated()
            ->assertJsonPath('listing.discounted_price', 252);

        Queue::assertPushed(SyncProductToSearch::class);

        $listingId = $listingRes->json('listing.id');

        // Confirm stock refreshes last_confirmed_at
        $this->actingAs($shopkeeper)
            ->patchJson("/api/shopkeeper/listings/{$listingId}/confirm-stock")
            ->assertOk()
            ->assertJsonStructure(['listing' => ['last_confirmed_at']]);

        // Toggle listing
        $this->actingAs($shopkeeper)
            ->patchJson("/api/shopkeeper/listings/{$listingId}/toggle")
            ->assertOk()
            ->assertJsonPath('listing.is_active', false);

        // Other shopkeeper cannot update this listing
        $otherSk = User::create([
            'name' => 'Other SK',
            'email' => 'sk2@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'shopkeeper',
        ]);
        Shop::create([
            'user_id' => $otherSk->id,
            'name' => 'Other Shop',
            'slug' => 'other-shop',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $this->actingAs($otherSk)
            ->putJson("/api/shopkeeper/listings/{$listingId}", ['price' => 100])
            ->assertForbidden();
    }

    public function test_admin_can_reject_shop_with_reason_and_toggle_active(): void
    {
        Event::fake([ShopStatusChanged::class]);

        $shopkeeper = User::create([
            'name' => 'SK',
            'email' => 'sk3@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'shopkeeper',
        ]);
        $shop = Shop::create([
            'user_id' => $shopkeeper->id,
            'name' => 'Pending Shop',
            'slug' => 'pending-shop',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
        ]);
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin2@nearbi.com',
            'password' => Hash::make('Admin@1234'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->patchJson("/api/admin/shops/{$shop->id}/reject", [
                'reason' => 'Invalid address proof',
            ])
            ->assertOk()
            ->assertJsonPath('shop.verification_status', 'rejected')
            ->assertJsonPath('shop.rejection_reason', 'Invalid address proof');

        Event::assertDispatched(ShopStatusChanged::class);

        $this->actingAs($admin)
            ->patchJson("/api/admin/shops/{$shop->id}/toggle-active")
            ->assertOk()
            ->assertJsonPath('shop.is_active', true);
    }
}
