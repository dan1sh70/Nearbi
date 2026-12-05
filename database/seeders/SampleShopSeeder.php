<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopListing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SampleShopSeeder extends Seeder
{
    public function run(): void
    {
        $centerLat = (float) config('nearbi.seed.center_lat', 12.9716);
        $centerLng = (float) config('nearbi.seed.center_lng', 77.5946);

        // 6 approved shops scattered within ~0.3 km to ~2.8 km of the center point
        $shopsData = [
            [
                'owner_name' => 'Rajesh Sharma',
                'owner_email' => 'sharma.store@nearbi.com',
                'owner_phone' => '+919800000001',
                'name' => 'Sharma General Store',
                'address' => '12 Main Market Road, Indiranagar',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560038',
                'lat_offset' => 0.0025,   // ~0.28 km N
                'lng_offset' => 0.0020,   // ~0.22 km E -> ~0.35 km
                'supports_ordering' => true,
                'min_order_amount' => 100,
                'opening_time' => '07:00:00',
                'closing_time' => '22:30:00',
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            ],
            [
                'owner_name' => 'Meena Patel',
                'owner_email' => 'patel.mart@nearbi.com',
                'owner_phone' => '+919800000002',
                'name' => 'Patel Super Mart',
                'address' => '45 100 Feet Road, Near Metro',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560038',
                'lat_offset' => -0.0080,  // ~0.89 km S
                'lng_offset' => 0.0065,   // ~0.70 km E -> ~1.1 km
                'supports_ordering' => true,
                'min_order_amount' => 150,
                'opening_time' => '08:00:00',
                'closing_time' => '22:00:00',
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            ],
            [
                'owner_name' => 'Dr. Anand Rao',
                'owner_email' => 'apollo.care@nearbi.com',
                'owner_phone' => '+919800000003',
                'name' => 'Rao Medico & Daily Needs',
                'address' => '88 Church Street Cross',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560001',
                'lat_offset' => 0.0040,   // ~0.44 km N
                'lng_offset' => -0.0055,  // ~0.60 km W -> ~0.74 km
                'supports_ordering' => false,
                'min_order_amount' => 0,
                'opening_time' => '08:00:00',
                'closing_time' => '23:00:00',
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            ],
            [
                'owner_name' => 'Vikram Nair',
                'owner_email' => 'nair.tech@nearbi.com',
                'owner_phone' => '+919800000004',
                'name' => 'Nair Electronics & Mobile Hub',
                'address' => '21 Brigade Road Arcade',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560025',
                'lat_offset' => -0.0140,  // ~1.55 km S
                'lng_offset' => -0.0110,  // ~1.19 km W -> ~1.95 km
                'supports_ordering' => true,
                'min_order_amount' => 200,
                'opening_time' => '10:00:00',
                'closing_time' => '21:30:00',
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
            ],
            [
                'owner_name' => 'Suresh Gupta',
                'owner_email' => 'gupta.kirana@nearbi.com',
                'owner_phone' => '+919800000005',
                'name' => 'Gupta Kirana & Provisions',
                'address' => '5 Residency Cross Road',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560025',
                'lat_offset' => 0.0180,   // ~2.00 km N
                'lng_offset' => 0.0140,   // ~1.52 km E -> ~2.5 km
                'supports_ordering' => false,
                'min_order_amount' => 0,
                'opening_time' => '06:30:00',
                'closing_time' => '22:00:00',
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            ],
            [
                'owner_name' => 'Farhan Khan',
                'owner_email' => 'fresh.basket@nearbi.com',
                'owner_phone' => '+919800000006',
                'name' => 'Fresh Basket Neighbourhood Store',
                'address' => '102 Ulsoor Lake View Road',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560008',
                'lat_offset' => 0.0120,   // ~1.33 km N
                'lng_offset' => -0.0200,  // ~2.17 km W -> ~2.55 km
                'supports_ordering' => true,
                'min_order_amount' => 99,
                'opening_time' => '07:30:00',
                'closing_time' => '22:30:00',
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            ],
        ];

        $allProducts = Product::orderBy('id')->get();
        if ($allProducts->isEmpty()) {
            return;
        }

        // Core shared products that appear in multiple shops at varying prices
        $amulButter = $allProducts->firstWhere('slug', 'amul-butter-500g');
        $paracetamol = $allProducts->firstWhere('slug', 'paracetamol-500mg-tablets-15-tablets');
        $usbcCable = $allProducts->firstWhere('slug', 'anker-usb-c-to-usb-c-cable-1m');
        $maggi = $allProducts->firstWhere('slug', 'maggi-2-minute-masala-noodles-280g');
        $tataSalt = $allProducts->firstWhere('slug', 'tata-salt-iodized-1kg');

        // Unique product only in one shop
        $pedigree = $allProducts->firstWhere('slug', 'pedigree-adult-chicken-veg-12kg');

        foreach ($shopsData as $index => $data) {
            $user = User::updateOrCreate(
                ['email' => $data['owner_email']],
                [
                    'name' => $data['owner_name'],
                    'phone' => $data['owner_phone'],
                    'password' => Hash::make('Shop@1234'),
                    'role' => 'shopkeeper',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $shop = Shop::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => $data['name'],
                    'slug' => Str::slug($data['name']),
                    'description' => "Trusted local store in {$data['city']} for daily essentials and more.",
                    'phone' => $data['owner_phone'],
                    'email' => $data['owner_email'],
                    'address' => $data['address'],
                    'city' => $data['city'],
                    'state' => $data['state'],
                    'pincode' => $data['pincode'],
                    'latitude' => round($centerLat + $data['lat_offset'], 8),
                    'longitude' => round($centerLng + $data['lng_offset'], 8),
                    'is_verified' => true,
                    'is_active' => true,
                    'verification_status' => 'approved',
                    'supports_ordering' => $data['supports_ordering'],
                    'min_order_amount' => $data['min_order_amount'],
                    'opening_time' => $data['opening_time'],
                    'closing_time' => $data['closing_time'],
                    'working_days' => $data['working_days'],
                ]
            );

            // Deterministic slice of 18-24 products per shop
            $listingProducts = collect();

            // Put Amul Butter 500g in shops 0, 1, 4 (3 shops!) at different prices
            if ($amulButter && in_array($index, [0, 1, 4], true)) {
                $listingProducts->push([
                    'product' => $amulButter,
                    'price' => [285, 275, 290][$index === 0 ? 0 : ($index === 1 ? 1 : 2)],
                    'discount_type' => $index === 0 ? 'percent' : 'none',
                    'discount_value' => $index === 0 ? 5 : 0,
                    'stock_quantity' => 25,
                    'stock_status' => 'in_stock',
                ]);
            }

            // Put Paracetamol in shops 0, 2, 5
            if ($paracetamol && in_array($index, [0, 2, 5], true)) {
                $listingProducts->push([
                    'product' => $paracetamol,
                    'price' => 30 + ($index * 2),
                    'discount_type' => 'none',
                    'discount_value' => 0,
                    'stock_quantity' => 40,
                    'stock_status' => 'in_stock',
                ]);
            }

            // Put USB-C Cable in shops 3, 5
            if ($usbcCable && in_array($index, [3, 5], true)) {
                $listingProducts->push([
                    'product' => $usbcCable,
                    'price' => $index === 3 ? 699 : 749,
                    'discount_type' => $index === 3 ? 'flat' : 'none',
                    'discount_value' => $index === 3 ? 50 : 0,
                    'stock_quantity' => 12,
                    'stock_status' => 'in_stock',
                ]);
            }

            // Put Maggi & Tata Salt in 4 shops
            if ($maggi && in_array($index, [0, 1, 4, 5], true)) {
                $listingProducts->push([
                    'product' => $maggi,
                    'price' => 56 + $index,
                    'discount_type' => 'none',
                    'discount_value' => 0,
                    'stock_quantity' => 30,
                    'stock_status' => 'in_stock',
                ]);
            }

            if ($tataSalt && in_array($index, [0, 1, 2, 4], true)) {
                $listingProducts->push([
                    'product' => $tataSalt,
                    'price' => 28,
                    'discount_type' => 'none',
                    'discount_value' => 0,
                    'stock_quantity' => 50,
                    'stock_status' => 'in_stock',
                ]);
            }

            // Pedigree only in shop 1
            if ($pedigree && $index === 1) {
                $listingProducts->push([
                    'product' => $pedigree,
                    'price' => 320,
                    'discount_type' => 'percent',
                    'discount_value' => 10,
                    'stock_quantity' => 8,
                    'stock_status' => 'limited',
                ]);
            }

            // Fill remaining up to 18-24 products deterministically
            $existingIds = $listingProducts->pluck('product.id')->all();
            $pool = $allProducts->whereNotIn('id', $existingIds)
                ->reject(fn ($p) => in_array($p->id, array_filter([
                    $amulButter?->id,
                    $paracetamol?->id,
                    $usbcCable?->id,
                    $pedigree?->id,
                ])))
                ->values();

            $targetExtra = 16 + ($index % 4); // 16..19 extra => ~19-24 total per shop
            $offset = ($index * 7) % max(1, $pool->count());
            $rotated = $pool->slice($offset)->concat($pool->slice(0, $offset))->take($targetExtra);

            foreach ($rotated as $i => $product) {
                $basePrice = 45 + (($product->id * 17 + $index * 11) % 450);
                $isOut = ($i % 9 === 0);
                $isLimited = (!$isOut && $i % 5 === 0);
                $hasDiscount = (!$isOut && $i % 4 === 0);

                $listingProducts->push([
                    'product' => $product,
                    'price' => $basePrice,
                    'discount_type' => $hasDiscount ? 'percent' : 'none',
                    'discount_value' => $hasDiscount ? 10 : 0,
                    'stock_quantity' => $isOut ? 0 : ($isLimited ? 3 : 20 + $i),
                    'stock_status' => $isOut ? 'out_of_stock' : ($isLimited ? 'limited' : 'in_stock'),
                ]);
            }

            foreach ($listingProducts as $item) {
                ShopListing::updateOrCreate(
                    [
                        'shop_id' => $shop->id,
                        'product_id' => $item['product']->id,
                    ],
                    [
                        'price' => $item['price'],
                        'discount_type' => $item['discount_type'],
                        'discount_value' => $item['discount_value'],
                        'stock_quantity' => $item['stock_quantity'],
                        'stock_status' => $item['stock_status'],
                        'is_active' => true,
                        'last_confirmed_at' => now()->subHours($index + 1),
                    ]
                );
            }
        }
    }
}
