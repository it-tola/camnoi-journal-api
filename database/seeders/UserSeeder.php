<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            [
                'email' => 'virachamreun@gmail.com'
            ],
            [
                'name' => 'Chamreun Vira',
                'password' => Hash::make('Vira168'),
                'department' => 'Computer Science',
                'role' => UserRole::Admin->value
            ]
        );
    }
}
