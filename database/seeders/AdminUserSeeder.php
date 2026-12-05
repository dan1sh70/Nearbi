<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@nearbi.com'],
            [
                'name' => 'Nearbi Admin',
                'phone' => '+919000000001',
                'password' => Hash::make('Admin@1234'),
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'customer@nearbi.com'],
            [
                'name' => 'Demo Customer',
                'phone' => '+919000000002',
                'password' => Hash::make('Customer@1234'),
                'role' => 'customer',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
