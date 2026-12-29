<?php

namespace Database\Seeders;

use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed only store settings (Rp 0 notes) and initial 2-role accounts.
     * ZERO dummy transactions, expenses, or daily cash rows.
     */
    public function run(): void
    {
        StoreSetting::current();

        User::query()->firstOrCreate(
            ['email' => 'admin@bintangflorist.local'],
            [
                'name' => 'Owner Bintang Florist',
                'password' => 'admin123',
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'kasir@bintangflorist.local'],
            [
                'name' => 'Kasir & Operator',
                'password' => 'kasir123',
                'role' => User::ROLE_KASIR_OPERATOR,
                'is_active' => true,
            ]
        );
    }
}
