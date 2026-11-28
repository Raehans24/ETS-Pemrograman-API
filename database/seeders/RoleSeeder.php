<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => Role::GUEST,
                'description' => 'Pengunjung dengan akses read-only menggunakan API Key',
            ],
            [
                'name' => Role::KASIR,
                'description' => 'Kasir dengan akses JWT untuk pencarian, input transaksi, statistik, dan generate API Key',
            ],
            [
                'name' => Role::ADMIN,
                'description' => 'Administrator dengan akses penuh CRUD data, manajemen kasir, dan audit log',
            ],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role['name']], $role);
        }
    }
}
