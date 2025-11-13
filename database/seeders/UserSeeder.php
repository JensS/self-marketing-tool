<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a default user
        // Default credentials: admin@selfmarketingtool.local / password
        User::firstOrCreate(
            ['email' => 'admin@selfmarketingtool.local'],
            [
                'name' => 'Admin User',
                'password' => bcrypt('password'),
                'timezone' => config('app.timezone', 'Europe/Berlin'),
                'currency' => 'EUR',
                'email_verified_at' => now(),
            ]
        );
    }
}
