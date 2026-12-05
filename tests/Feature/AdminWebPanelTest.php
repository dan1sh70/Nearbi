<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\SearchLog;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminWebPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_redirected_and_non_admin_blocked(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $customer = User::create([
            'name' => 'Customer',
            'email' => 'cust@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'customer',
        ]);

        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_admin_can_login_and_manage_shops_products_categories_users_and_insights(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@nearbi.com',
            'password' => Hash::make('Admin@1234'),
            'role' => 'admin',
        ]);

        $this->post('/admin/login', [
            'email' => 'admin@nearbi.com',
            'password' => 'Admin@1234',
        ])->assertRedirect('/admin');

        $sk = User::create([
            'name' => 'Shop Owner',
            'email' => 'owner@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'shopkeeper',
        ]);

        $shop = Shop::create([
            'user_id' => $sk->id,
            'name' => 'Web Pending Store',
            'slug' => 'web-pending-store',
            'city' => 'Bengaluru',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
        ]);

        $cat = Category::create(['name' => 'Dairy', 'slug' => 'dairy']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Proposed Curd',
            'slug' => 'proposed-curd',
            'is_verified' => false,
        ]));

        SearchLog::create([
            'query' => 'organic honey',
            'lat' => 12.9716,
            'lng' => 77.5946,
            'radius_km' => 5,
            'results_count' => 0,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Web Pending Store');
        $this->actingAs($admin)->get('/admin/shops')->assertOk()->assertSee('Web Pending Store');
        $this->actingAs($admin)->get('/admin/products')->assertOk()->assertSee('Proposed Curd');
        $this->actingAs($admin)->get('/admin/categories')->assertOk()->assertSee('Dairy');
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('Shop Owner');
        $this->actingAs($admin)->get('/admin/search-insights')->assertOk()->assertSee('organic honey');

        // Approve shop via web form
        $this->actingAs($admin)->patch("/admin/shops/{$shop->id}/approve")->assertRedirect();
        $this->assertTrue($shop->fresh()->is_verified);

        // Verify product via web form
        $this->actingAs($admin)->patch("/admin/products/{$product->id}/verify")->assertRedirect();
        $this->assertTrue($product->fresh()->is_verified);

        // Toggle user active via web form
        $this->actingAs($admin)->patch("/admin/users/{$sk->id}/toggle-active")->assertRedirect();
        $this->assertFalse($sk->fresh()->is_active);

        // Admin Banners & Ads setup + Home rendering
        $this->actingAs($admin)->get('/admin/marketing')->assertOk();
        $this->actingAs($admin)->post('/admin/banners', [
            'title' => 'Weekend Dairy Promo',
            'subtitle' => 'Fresh milk & butter',
            'cta_text' => 'Explore',
            'cta_url' => '/search?q=Amul',
            'bg_color' => '#2874F0',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/ads', [
            'title' => 'Featured Local Store',
            'subtitle' => '10% Off Today',
            'placement' => 'right',
            'badge_text' => 'Sponsored',
        ])->assertRedirect();

        $this->get('/')->assertOk()->assertSee('Weekend Dairy Promo')->assertSee('Featured Local Store');
    }
}
