<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::firstOrCreate(['name' => Role::ADMIN]);
        $kasirRole = Role::firstOrCreate(['name' => Role::KASIR]);

        User::firstOrCreate(
            ['email' => 'admin@supermarket.test'],
            [
                'name' => 'Administrator',
                'password' => 'password123',
                'role_id' => $adminRole->id,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'kasir@supermarket.test'],
            [
                'name' => 'Kasir Utama',
                'password' => 'password123',
                'role_id' => $kasirRole->id,
                'is_active' => true,
            ]
        );
    }
}
