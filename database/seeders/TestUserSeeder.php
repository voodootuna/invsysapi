<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin user for testing
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'phone' => '555-0001',
            'department' => 'Management',
            'is_active' => true,
        ]);

        // Regular employee
        User::create([
            'name' => 'John Employee',
            'email' => 'employee@test.com',
            'password' => Hash::make('password'),
            'role' => 'employee',
            'phone' => '555-0002',
            'department' => 'Operations',
            'is_active' => true,
        ]);

        // Contractor
        User::create([
            'name' => 'Mike Contractor',
            'email' => 'contractor@test.com',
            'password' => Hash::make('password'),
            'role' => 'contractor',
            'phone' => '555-0003',
            'department' => null,
            'is_active' => true,
        ]);
    }
}
