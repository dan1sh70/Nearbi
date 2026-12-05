<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ShopListing;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase8HardeningAndAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_consistent_error_format_and_search_rate_limit(): void
    {
        Cache::flush();

        // Validation error format
        $this->getJson('/api/search')
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['q', 'lat', 'lng']]);

        // Rate limit: 60 requests/min per IP on /api/search/suggest
        for ($i = 0; $i < 60; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
                ->getJson('/api/search/suggest?q=amul')
                ->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->getJson('/api/search/suggest?q=amul')
            ->assertStatus(429);
    }

    public function test_acceptance_checks_with_seeded_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $centerLat = (float) config('nearbi.seed.center_lat', 12.9716);
        $centerLng = (float) config('nearbi.seed.center_lng', 77.5946);

        // 1. Search "Amul Butter" from center point returns 3 shops with coordinates, distances, prices, badges
        $searchRes = $this->getJson("/api/search?q=Amul+Butter&lat={$centerLat}&lng={$centerLng}&radius=5");
        $searchRes->assertOk()
            ->assertJsonPath('data.0.summary.shop_count', 3)
            ->assertJsonCount(3, 'data.0.shops');

        $searchShopIds = collect($searchRes->json('data.0.shops'))->pluck('shop_id')->sort()->values()->all();
        $firstShop = $searchRes->json('data.0.shops.0');
        $this->assertArrayHasKey('location', $firstShop);
        $this->assertArrayHasKey('distance_km', $firstShop);
        $this->assertArrayHasKey('discounted_price', $firstShop);
        $this->assertArrayHasKey('badges', $firstShop);

        // 2. Moving search point ~10 km away returns 0 in range + suggestions / expanded radius
        $farLat = $centerLat + 0.09; // ~10 km north
        $farRes = $this->getJson("/api/search?q=Amul+Butter&lat={$farLat}&lng={$centerLng}&radius=5");
        $farRes->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonStructure(['suggestions' => ['message', 'expanded_radius_km', 'expanded_results', 'similar_products']]);
        $this->assertNotNull($farRes->json('suggestions.expanded_radius_km'));

        // 3. Markers endpoint returns the same shops as search endpoint
        $amul500g = Product::where('slug', 'amul-butter-500g')->firstOrFail();
        $markersRes = $this->getJson("/api/map/markers?product_id={$amul500g->id}&lat={$centerLat}&lng={$centerLng}&radius=5");
        $markersRes->assertOk()->assertJsonCount(3, 'data');
        $markerShopIds = collect($markersRes->json('data'))->pluck('shop_id')->sort()->values()->all();
        $this->assertEquals($searchShopIds, $markerShopIds);

        // 4. A new shop appears in search ONLY after admin approval
        $newSk = User::create([
            'name' => 'New SK',
            'email' => 'newsk@nearbi.com',
            'password' => Hash::make('Pass1234'),
            'role' => 'shopkeeper',
        ]);

        $newShopId = $this->actingAs($newSk)->postJson('/api/shopkeeper/shop', [
            'name' => 'Newly Registered Store',
            'phone' => '+919876500000',
            'address' => '1 Test Ave',
            'city' => 'Bengaluru',
            'latitude' => $centerLat + 0.001,
            'longitude' => $centerLng + 0.001,
        ])->assertCreated()->json('shop.id');

        // Insert listing directly to test search visibility before approval
        $newListing = ShopListing::create([
            'shop_id' => $newShopId,
            'product_id' => $amul500g->id,
            'price' => 260,
            'stock_quantity' => 10,
            'stock_status' => 'in_stock',
            'is_active' => true,
        ]);

        $beforeApproval = $this->getJson("/api/search?q=Amul+Butter&lat={$centerLat}&lng={$centerLng}&radius=5");
        $this->assertCount(3, $beforeApproval->json('data.0.shops'));

        $admin = User::where('email', 'admin@nearbi.com')->firstOrFail();
        $this->actingAs($admin)->patchJson("/api/admin/shops/{$newShopId}/approve")->assertOk();

        $afterApproval = $this->getJson("/api/search?q=Amul+Butter&lat={$centerLat}&lng={$centerLng}&radius=5");
        $this->assertCount(4, $afterApproval->json('data.0.shops'));

        // 5. Marking a listing out of stock removes the shop from default results
        $newSk->refresh();
        $this->actingAs($newSk)
            ->patchJson("/api/shopkeeper/listings/{$newListing->id}/confirm-stock", [
                'stock_status' => 'out_of_stock',
            ])->assertOk();

        $afterOos = $this->getJson("/api/search?q=Amul+Butter&lat={$centerLat}&lng={$centerLng}&radius=5");
        $this->assertCount(3, $afterOos->json('data.0.shops'));
    }
}
