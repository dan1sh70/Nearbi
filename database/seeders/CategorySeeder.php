<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'Groceries & Staples' => ['Rice & Grains', 'Dairy & Butter', 'Cooking Oil & Ghee', 'Snacks & Biscuits'],
            'Pharmacy & Health' => ['Pain & Fever', 'Cold & Cough', 'First Aid', 'Vitamins & Supplements'],
            'Electronics & Accessories' => ['Cables & Chargers', 'Audio & Earphones', 'Power Banks', 'Batteries & Bulbs'],
            'Personal Care' => ['Oral Care', 'Bath & Body', 'Hair Care', 'Skin Care'],
            'Beverages' => ['Tea & Coffee', 'Soft Drinks & Juices', 'Water & Energy Drinks'],
            'Household & Cleaning' => ['Detergents & Dishwash', 'Disinfectants', 'Paper & Tissues'],
            'Stationery & Office' => ['Notebooks & Pens', 'Adhesives & Tapes'],
            'Baby & Pet Care' => ['Baby Diapers & Wipes', 'Pet Food'],
        ];

        $sortOrder = 1;
        foreach ($tree as $rootName => $children) {
            $root = Category::updateOrCreate(
                ['slug' => Str::slug($rootName)],
                [
                    'name' => $rootName,
                    'parent_id' => null,
                    'is_active' => true,
                    'sort_order' => $sortOrder++,
                ]
            );

            $childSort = 1;
            foreach ($children as $childName) {
                Category::updateOrCreate(
                    ['slug' => Str::slug($childName)],
                    [
                        'name' => $childName,
                        'parent_id' => $root->id,
                        'is_active' => true,
                        'sort_order' => $childSort++,
                    ]
                );
            }
        }
    }
}
