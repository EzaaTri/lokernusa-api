<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    /**
     * Seed the default super admin account.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'superadmin@lokernusa.id'],
            [
                'name' => 'Super Admin LokerNusa',
                'password' => 'password123',
                'role' => 'super_admin',
                'is_active' => true,
                'phone' => '081100000000',
                'city' => 'Jakarta',
                'bio' => 'Pengelola utama tingkat tertinggi platform LokerNusa.',
            ]
        );
    }
}
