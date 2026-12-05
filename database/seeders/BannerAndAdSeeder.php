<?php

namespace Database\Seeders;

use App\Models\Ad;
use App\Models\Banner;
use Illuminate\Database\Seeder;

class BannerAndAdSeeder extends Seeder
{
    public function run(): void
    {
        $banners = [
            [
                'title' => 'Fresh Dairy & Morning Essentials',
                'subtitle' => 'Compare Amul Butter, milk & bread prices across local stores within 5 km.',
                'image_url' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=900&q=80',
                'cta_text' => 'Shop Groceries',
                'cta_url' => '/search?q=Amul+Butter',
                'bg_color' => '#2874F0',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Neighbourhood Pharmacy in Minutes',
                'subtitle' => 'Check real-time stock for Paracetamol, first-aid & wellness nearby.',
                'image_url' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?auto=format&fit=crop&w=900&q=80',
                'cta_text' => 'Search Pharmacy',
                'cta_url' => '/search?q=Paracetamol',
                'bg_color' => '#1E5BC6',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'title' => 'Cables, Chargers & Electronics',
                'subtitle' => 'Pick up Anker USB-C cables & fast chargers from nearby tech shops today.',
                'image_url' => 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?auto=format&fit=crop&w=900&q=80',
                'cta_text' => 'Explore Tech',
                'cta_url' => '/search?q=USB-C',
                'bg_color' => '#0F172A',
                'sort_order' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($banners as $b) {
            Banner::updateOrCreate(['title' => $b['title']], $b);
        }

        $ads = [
            [
                'title' => 'Sharma General Store',
                'subtitle' => 'Extra 5% Off on Amul & Dairy Packs',
                'image_url' => 'https://images.unsplash.com/photo-1604719312566-8912e9227c6a?auto=format&fit=crop&w=600&q=80',
                'target_url' => '/search?q=Amul+Butter',
                'placement' => 'right',
                'badge_text' => 'Featured Store',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Nair Tech Hub',
                'subtitle' => 'Fast Charging USB-C Gear In Stock',
                'image_url' => 'https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=600&q=80',
                'target_url' => '/search?q=USB-C',
                'placement' => 'left',
                'badge_text' => 'Sponsored',
                'sort_order' => 2,
                'is_active' => true,
            ],
        ];

        foreach ($ads as $a) {
            Ad::updateOrCreate(['title' => $a['title']], $a);
        }
    }
}
