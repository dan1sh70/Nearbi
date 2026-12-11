<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardAjaxApiTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedShopkeeper(): array
    {
        $user = User::factory()->create(['role' => 'shopkeeper']);
        $shop = Shop::create([
            'user_id' => $user->id,
            'name' => 'Nearbi Test Store',
            'address' => '100 MG Road',
            'city' => 'Bengaluru',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        return [$user, $shop];
    }

    public function test_listings_crud_returns_standard_json_envelope(): void
    {
        [$sk, $shop] = $this->createVerifiedShopkeeper();

        // 1. Update barcode pricing mode (200 JSON)
        $this->actingAs($sk)
            ->patchJson('/shopkeeper/listings/barcode-settings', ['barcode_pricing_mode' => 'later'])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => __('messages.listing.barcode_settings_later'),
                'data' => ['barcode_pricing_mode' => 'later'],
            ]);

        // 2. Create listing via barcode-save (201 JSON)
        $createRes = $this->actingAs($sk)
            ->postJson('/shopkeeper/listings/barcode-save', [
                'barcode' => '',
                'name' => 'Filter Coffee 250g',
                'brand' => 'Cothas',
                'category' => 'Beverages',
                'unit' => '250g',
                'stock_quantity' => 12,
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.listing.name', 'Filter Coffee 250g')
            ->assertJsonPath('data.listing.is_draft', true)
            ->assertJsonPath('data.counts.drafts', 1);

        $listingId = $createRes->json('data.listing.id');

        // 3. Fetch listings JSON (dataTable endpoint)
        $this->actingAs($sk)
            ->getJson('/shopkeeper/listings?status=draft&q=Filter')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.items.0.id', $listingId);

        // 4. Publish / inline edit price (200 JSON)
        $this->actingAs($sk)
            ->patchJson("/shopkeeper/listings/{$listingId}/publish", [
                'price' => 285,
                'stock_quantity' => 15,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.listing.is_draft', false)
            ->assertJsonPath('data.listing.price', 285)
            ->assertJsonPath('data.counts.drafts', 0)
            ->assertJsonPath('data.counts.active', 1);

        // 5. Confirm stock (200 JSON)
        $this->actingAs($sk)
            ->patchJson("/shopkeeper/listings/{$listingId}/confirm")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.listing.id', $listingId);

        // 6. Delete listing (200 JSON with id)
        $this->actingAs($sk)
            ->deleteJson("/shopkeeper/listings/{$listingId}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $listingId)
            ->assertJsonPath('data.counts.total', 0);
    }

    public function test_listings_validation_422_403_404_401_and_500_json_envelopes(): void
    {
        [$sk1, $shop1] = $this->createVerifiedShopkeeper();
        [$sk2, $shop2] = $this->createVerifiedShopkeeper();

        $cat = Category::create(['name' => 'Dairy', 'slug' => 'dairy', 'is_active' => true]);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'A2 Milk',
            'is_active' => true,
            'is_verified' => true,
        ]));
        $listing = ShopListing::create([
            'shop_id' => $shop2->id,
            'product_id' => $product->id,
            'price' => 90,
            'discount_type' => 'none',
            'discount_value' => 0,
            'stock_quantity' => 5,
            'stock_status' => 'in_stock',
            'is_active' => true,
            'is_draft' => false,
        ]);

        // 422 Validation error with human message
        $this->actingAs($sk1)
            ->postJson('/shopkeeper/listings/barcode-save', [
                'name' => '',
                'price' => -5,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', __('messages.validation_failed'))
            ->assertJsonPath('errors.name.0', __('messages.validation.name_required'));

        // 403 Forbidden when editing another shopkeeper's listing
        $this->actingAs($sk1)
            ->patchJson("/shopkeeper/listings/{$listing->id}/publish", ['price' => 100])
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', __('messages.forbidden'));

        // 404 Not found
        $this->actingAs($sk1)
            ->deleteJson('/shopkeeper/listings/999999')
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', __('messages.not_found'));

        // 401 Unauthenticated / expired session
        auth()->logout();
        $this->getJson('/shopkeeper/listings')
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', __('messages.session_expired'));

        // 500 Server error never leaks stack trace / SQL and includes reference id
        Route::get('/_test-500-envelope', function () {
            throw new \RuntimeException('SQLSTATE[42S02]: Base table or view not found: secret_sql_detail');
        });

        $errRes = $this->getJson('/_test-500-envelope')
            ->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', __('messages.server_error'))
            ->assertJsonStructure(['success', 'message', 'reference']);

        $this->assertStringStartsWith('ERR-', $errRes->json('reference'));
        $this->assertStringNotContainsString('SQLSTATE', $errRes->getContent());
    }

    public function test_non_json_requests_still_redirect_cleanly(): void
    {
        [$sk] = $this->createVerifiedShopkeeper();

        $this->actingAs($sk)
            ->patch('/shopkeeper/listings/barcode-settings', ['barcode_pricing_mode' => 'later'])
            ->assertRedirect();
    }

    public function test_remaining_shopkeeper_and_admin_endpoints_return_standard_json_envelopes(): void
    {
        [$sk, $shop] = $this->createVerifiedShopkeeper();
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        // Shopkeeper: shop.save, notifications.read, ads.*, subscribe.*, orders.poll
        $this->actingAs($sk)
            ->postJson('/shopkeeper/shop', [
                'name' => 'Updated Store',
                'phone' => '9988776655',
                'address' => '12 Main Rd',
                'city' => 'Bengaluru',
                'latitude' => 12.9716,
                'longitude' => 77.5946,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.shop.name', 'Updated Store');

        $this->actingAs($sk)
            ->postJson('/shopkeeper/notifications/read')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.unread_count', 0);

        $adRes = $this->actingAs($sk)
            ->postJson('/shopkeeper/ads', [
                'title' => 'Weekend Deal',
                'destination_type' => 'storefront',
                'placement' => 'right',
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true);
        $adId = $adRes->json('data.ad.id');

        $this->actingAs($sk)
            ->patchJson("/shopkeeper/ads/{$adId}/toggle")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($sk)
            ->deleteJson("/shopkeeper/ads/{$adId}")
            ->assertOk()
            ->assertJsonPath('data.id', $adId);

        $this->actingAs($sk)
            ->getJson('/shopkeeper/orders/poll')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pending_count', 0);

        $this->actingAs($sk)
            ->postJson('/shopkeeper/subscribe', ['plan' => 'monthly'])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Admin: categories, brands, products, shops, users, banners, utm
        $catRes = $this->actingAs($admin)
            ->postJson('/admin/categories', ['name' => 'Snacks'])
            ->assertStatus(201)
            ->assertJsonPath('success', true);
        $catId = $catRes->json('data.category.id');

        $brandRes = $this->actingAs($admin)
            ->postJson('/admin/brands', ['name' => 'Haldirams'])
            ->assertStatus(201)
            ->assertJsonPath('success', true);
        $brandId = $brandRes->json('data.brand.id');

        $prodRes = $this->actingAs($admin)
            ->postJson('/admin/products', [
                'category_id' => $catId,
                'brand_id' => $brandId,
                'name' => 'Aloo Bhujia',
                'unit' => '200g',
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true);
        $prodId = $prodRes->json('data.product.id');

        $this->actingAs($admin)
            ->patchJson("/admin/products/{$prodId}/verify")
            ->assertOk()
            ->assertJsonPath('data.is_verified', true);

        $this->actingAs($admin)
            ->patchJson("/admin/shops/{$shop->id}/toggle-active")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($admin)
            ->patchJson("/admin/users/{$customer->id}/toggle-active")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $bannerRes = $this->actingAs($admin)
            ->postJson('/admin/banners', ['title' => 'Festive Sale'])
            ->assertStatus(201)
            ->assertJsonPath('success', true);
        $bannerId = $bannerRes->json('data.banner.id');

        $this->actingAs($admin)
            ->deleteJson("/admin/banners/{$bannerId}")
            ->assertOk()
            ->assertJsonPath('data.id', $bannerId);

        $utmRes = $this->actingAs($admin)
            ->postJson('/admin/utm', [
                'name' => 'Insta Bio',
                'destination_path' => '/search',
                'utm_source' => 'instagram',
                'utm_medium' => 'social',
                'utm_campaign' => 'launch',
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true);
        $utmId = $utmRes->json('data.utm.id');

        $this->actingAs($admin)
            ->deleteJson("/admin/utm/{$utmId}")
            ->assertOk()
            ->assertJsonPath('data.id', $utmId);
    }

    public function test_audit_hardening_rate_limit_view_dedup_public_storage_and_form_requests(): void
    {
        Storage::fake('public');
        Notification::fake();

        [$sk, $shop] = $this->createVerifiedShopkeeper();

        // 1. Shop view deduplication: visiting twice in one session increments views_count once
        $this->get("/shops/{$shop->slug}")->assertOk();
        $this->get("/shops/{$shop->slug}")->assertOk();
        $this->assertEquals(1, $shop->fresh()->views_count);

        // 2. Guest rating endpoint is rate limited (10/min)
        for ($i = 0; $i < 10; $i++) {
            $this->post("/shops/{$shop->slug}/rate", ['rating' => 5])->assertRedirect();
        }
        $this->post("/shops/{$shop->slug}/rate", ['rating' => 5])->assertStatus(429);

        // 3. Product & Ad uploads store files on public disk (/storage/...)
        $prodImg = UploadedFile::fake()->image('item.jpg', 200, 200);
        $prodRes = $this->actingAs($sk)
            ->post('/shopkeeper/listings/barcode-save', [
                'name' => 'Storage Disk Honey',
                'price' => 250,
                'stock_quantity' => 5,
                'image_file' => $prodImg,
            ], ['Accept' => 'application/json'])
            ->assertStatus(201);

        $savedImageUrl = $prodRes->json('data.listing.image');
        $this->assertStringStartsWith('/storage/products/', $savedImageUrl);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $savedImageUrl));

        // 4. FormRequests return human validation messages
        $this->actingAs($sk)
            ->postJson('/shopkeeper/shop', ['name' => ''])
            ->assertStatus(422)
            ->assertJsonPath('errors.name.0', __('messages.validation.shop_name_required'));

        $this->actingAs($sk)
            ->postJson('/shopkeeper/ads', ['title' => '', 'destination_type' => 'storefront', 'placement' => 'right'])
            ->assertStatus(422)
            ->assertJsonPath('errors.title.0', __('messages.validation.ad_title_required'));

        $this->actingAs($sk)
            ->postJson('/shopkeeper/upload/csv', [])
            ->assertStatus(422)
            ->assertJsonPath('errors.file.0', __('messages.validation.upload_file_required'));
    }
}
