<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Admin', 'email' => 'admin@bookshop.com', 'role' => UserRole::ADMIN],
            ['name' => 'Store Keeper', 'email' => 'user@bookshop.com', 'role' => UserRole::USER],
        ];

        foreach ($users as $user) {
            User::firstOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'role' => $user['role'],
                    'password' => 'password', // hashed by the model cast
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
