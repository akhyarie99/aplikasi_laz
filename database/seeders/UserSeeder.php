<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Super Admin LAZ',
                'email' => 'admin@lazalazharcilacap.org',
                'role' => 'super_admin',
                'phone' => '6281234567890',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Admin Keuangan',
                'email' => 'keuangan@lazalazharcilacap.org',
                'role' => 'admin_keuangan',
                'phone' => '6281234567891',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Admin Program',
                'email' => 'program@lazalazharcilacap.org',
                'role' => 'admin_program',
                'phone' => '6281234567892',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Pimpinan LAZ Cilacap',
                'email' => 'pimpinan@lazalazharcilacap.org',
                'role' => 'pimpinan',
                'phone' => '6281234567893',
                'password' => Hash::make('password123'),
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }
    }
}
