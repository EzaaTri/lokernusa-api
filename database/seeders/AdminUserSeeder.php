<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the default admin account.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@lokernusa.id'],
            [
                'name' => 'Admin LokerNusa',
                'password' => 'password123',
                'role' => 'admin',
                'phone' => '081200000000',
                'city' => 'Jakarta',
                'bio' => 'Administrator utama platform LokerNusa.',
            ]
        );
    }
}
