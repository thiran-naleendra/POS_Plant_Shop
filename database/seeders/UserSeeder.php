<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed default users without removing existing records.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Admin',
                'email' => 'admin@plantpos.com',
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'Cashier',
                'email' => 'cashier@plantpos.com',
                'role' => User::ROLE_CASHIER,
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => Hash::make('password'),
                    'role' => $user['role'],
                    'status' => true,
                ],
            );
        }
    }
}
