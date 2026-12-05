<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\SearchLog;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase6AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_users_categories_brands_catalogue_merge_and_search_insights(): void
    {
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

        // Dashboard
        $this->actingAs($admin)
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.users_total', 2);

        // User toggle
        $this->actingAs($admin)
            ->patchJson("/api/admin/users/{$customer->id}/toggle-active")
            ->assertOk()
            ->assertJsonPath('user.is_active', false);

        // Category & Brand CRUD
        $catRes = $this->actingAs($admin)
            ->postJson('/api/admin/categories', ['name' => 'Frozen Foods'])
            ->assertCreated();
        $catId = $catRes->json('category.id');

        $brandRes = $this->actingAs($admin)
            ->postJson('/api/admin/brands', ['name' => 'Kwality Walls'])
            ->assertCreated();
        $brandId = $brandRes->json('brand.id');

        // Product CRUD + verify + merge
        $p1 = $this->actingAs($admin)
            ->postJson('/api/admin/products', [
                'category_id' => $catId,
                'brand_id' => $brandId,
                'name' => 'Cornetto Chocolate',
                'unit' => '100ml',
                'is_verified' => false,
            ])->assertCreated()->json('product.id');

        $this->actingAs($admin)
            ->patchJson("/api/admin/products/{$p1}/verify")
            ->assertOk()
            ->assertJsonPath('product.is_verified', true);

        $p2 = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $catId,
            'brand_id' => $brandId,
            'name' => 'Cornetto Choc Duplicate',
            'slug' => 'cornetto-dup',
            'is_verified' => false,
        ]))->id;

        $sk = User::create([
            'name' => 'SK',
            'email' => 'sk@nearbi.com',
            'password' => 'password',
            'role' => 'shopkeeper',
        ]);
        $shop = Shop::create([
            'user_id' => $sk->id,
            'name' => 'Ice Cream Shop',
            'slug' => 'ice-cream-shop',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
        ]);

        ShopListing::create([
            'shop_id' => $shop->id,
            'product_id' => $p2,
            'price' => 50,
            'stock_quantity' => 10,
        ]);

        $this->actingAs($admin)
            ->postJson("/api/admin/products/{$p2}/merge", ['target_product_id' => $p1])
            ->assertOk()
            ->assertJsonPath('product.id', $p1);

        $this->assertDatabaseMissing('products', ['id' => $p2]);
        $this->assertDatabaseHas('shop_listings', [
            'shop_id' => $shop->id,
            'product_id' => $p1,
        ]);

        // Search insights
        SearchLog::create([
            'query' => 'oat milk',
            'lat' => 12.9716,
            'lng' => 77.5946,
            'radius_km' => 5,
            'results_count' => 0,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->getJson('/api/admin/search-insights')
            ->assertOk()
            ->assertJsonPath('top_not_found_by_area.0.query', 'oat milk');
    }
}
