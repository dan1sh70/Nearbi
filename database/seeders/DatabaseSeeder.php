<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            BrandSeeder::class,
            AdminUserSeeder::class,
            ProductSeeder::class,
            SampleShopSeeder::class,
            BannerAndAdSeeder::class,
        ]);

        if (config('scout.driver') === 'meilisearch') {
            try {
                Artisan::call('scout:import', ['model' => Product::class]);
            } catch (Throwable) {
                // Meilisearch may not be running during offline seeding
            }
        }
    }
}
