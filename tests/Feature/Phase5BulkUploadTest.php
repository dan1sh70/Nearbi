<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase5BulkUploadTest extends TestCase
{
    use RefreshDatabase;

    private function makeVerifiedShopkeeper(): array
    {
        $user = User::create([
            'name' => 'Bulk SK',
            'email' => uniqid('sk_') . '@nearbi.com',
            'password' => 'password',
            'role' => 'shopkeeper',
        ]);

        $shop = Shop::create([
            'user_id' => $user->id,
            'name' => 'Bulk Mart ' . $user->id,
            'slug' => 'bulk-mart-' . $user->id,
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'is_verified' => true,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        return [$user, $shop];
    }

    public function test_barcode_lookup_found_and_not_found(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 0], 404),
        ]);

        [$user] = $this->makeVerifiedShopkeeper();
        $cat = Category::create(['name' => 'Dairy', 'slug' => 'dairy']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Amul Butter',
            'slug' => 'amul-butter-500g',
            'barcode' => '8901262010016',
            'is_active' => true,
            'is_verified' => true,
        ]));

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '8901262010016'])
            ->assertOk()
            ->assertJsonPath('source', 'nearbi')
            ->assertJsonPath('product.id', $product->id)
            ->assertJsonPath('already_listed', false);

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/barcode', ['barcode' => '0000000000000'])
            ->assertStatus(404)
            ->assertJsonPath('message', 'Product not found. You can create a new one.');
    }

    public function test_csv_upload_processes_rows_and_logs_errors(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 0], 404),
        ]);
        Storage::fake('local');
        [$user, $shop] = $this->makeVerifiedShopkeeper();
        $cat = Category::create(['name' => 'Staples', 'slug' => 'staples']);
        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $cat->id,
            'name' => 'Tata Salt',
            'slug' => 'tata-salt-1kg',
            'barcode' => '8904043010036',
            'is_active' => true,
            'is_verified' => true,
        ]));

        $csvContent = implode("\n", [
            'barcode,product_name,category,brand,unit,price,stock_quantity,discount_type,discount_value',
            '8904043010036,Tata Salt,Staples,Tata,1kg,28,40,none,0',
            '9999999999999,Unknown Item,Staples,None,1kg,50,10,none,0',
        ]);

        $file = UploadedFile::fake()->createWithContent('inventory.csv', $csvContent);

        $res = $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/csv', ['file' => $file]);

        $res->assertStatus(202);
        $jobId = $res->json('job.id');

        $this->assertDatabaseHas('product_upload_jobs', [
            'id' => $jobId,
            'status' => 'completed',
            'total_rows' => 2,
            'processed_rows' => 1,
            'failed_rows' => 1,
        ]);

        $this->assertDatabaseHas('shop_listings', [
            'shop_id' => $shop->id,
            'product_id' => $product->id,
            'price' => 28,
            'stock_quantity' => 40,
        ]);
    }

    public function test_image_scan_flags_low_confidence_and_handles_unreachable_ai_service(): void
    {
        [$user] = $this->makeVerifiedShopkeeper();
        $image = UploadedFile::fake()->image('item.jpg');

        Http::fake([
            '*/recognize' => Http::response([
                ['product_name' => 'Amul Butter', 'barcode' => '8901262010016', 'confidence' => 0.92],
                ['product_name' => 'Unknown Cheese', 'barcode' => null, 'confidence' => 0.45],
            ], 200),
        ]);

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/image-scan', ['image' => $image])
            ->assertOk()
            ->assertJsonPath('suggestions.0.needs_review', false)
            ->assertJsonPath('suggestions.1.needs_review', true);

        // Simulate unreachable AI service
        Http::fake([
            '*/recognize' => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
        ]);

        $this->actingAs($user)
            ->postJson('/api/shopkeeper/upload/image-scan', ['image' => UploadedFile::fake()->image('item2.jpg')])
            ->assertStatus(503);
    }

    public function test_propose_product_shows_only_for_proposing_shop_until_verified(): void
    {
        [$user1, $shop1] = $this->makeVerifiedShopkeeper();
        [$user2, $shop2] = $this->makeVerifiedShopkeeper();
        $cat = Category::create(['name' => 'Snacks', 'slug' => 'snacks']);

        $res = $this->actingAs($user1)
            ->postJson('/api/shopkeeper/catalogue/propose', [
                'category_id' => $cat->id,
                'name' => 'Special Homemade Pickle',
                'unit' => '250g',
            ]);

        $res->assertCreated()->assertJsonPath('product.is_verified', false);
        $productId = $res->json('product.id');

        // Shop 1 lists it
        $this->actingAs($user1)
            ->postJson('/api/shopkeeper/listings', [
                'product_id' => $productId,
                'price' => 120,
                'stock_quantity' => 5,
            ])->assertCreated();

        // Shop 2 lists it too (e.g. if they somehow had the ID), but search must ONLY show Shop 1
        $this->actingAs($user2)
            ->postJson('/api/shopkeeper/listings', [
                'product_id' => $productId,
                'price' => 110,
                'stock_quantity' => 5,
            ])->assertCreated();

        $search = $this->getJson('/api/search?q=Homemade+Pickle&lat=12.9716&lng=77.5946&radius=5');
        $search->assertOk()
            ->assertJsonCount(1, 'data.0.shops')
            ->assertJsonPath('data.0.shops.0.shop_id', $shop1->id);

        // Catalogue search for user1 includes it, for user2 excludes it
        $this->actingAs($user1)
            ->getJson('/api/shopkeeper/catalogue/search?q=Homemade')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($user2)
            ->getJson('/api/shopkeeper/catalogue/search?q=Homemade')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
