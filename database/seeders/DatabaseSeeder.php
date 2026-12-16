<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'System Admin', 'email' => 'admin@example.com', 'role' => Role::Admin],
            ['name' => 'Ram Technician', 'email' => 'tech@example.com', 'role' => Role::Technician],
            ['name' => 'Sita Employee', 'email' => 'employee@example.com', 'role' => Role::Requester],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'role' => $data['role'],
                    'status' => 'active',
                    'password' => Hash::make('password'),
                ]
            );
        }
    }
}