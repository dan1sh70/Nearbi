<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            'Amul',
            'Britannia',
            'Nestle',
            'Parle',
            'Tata',
            'ITC Aashirvaad',
            'Haldiram',
            'Mother Dairy',
            'Cipla',
            'Sun Pharma',
            'GSK',
            'Dabur',
            'Dettol',
            'Colgate',
            'boAt',
            'Anker',
            'Samsung',
            'Duracell',
            'Philips',
            'Surf Excel',
            'Classmate',
            'Pampers',
            'Pedigree',
            'Coca-Cola',
        ];

        foreach ($brands as $name) {
            Brand::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'is_active' => true,
                ]
            );
        }
    }
}
