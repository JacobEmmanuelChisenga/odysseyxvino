<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['phone' => '260970000001'],
            [
                'name' => 'Store Admin',
                'email' => 'admin@winedelivery.zm',
                'password' => 'Admin@12345',
                'pin' => '1234',
                'user_type' => 'staff',
                'role' => 'super_admin',
                'status' => true,
                'failed_pin_attempts' => 0,
                'pin_locked_until' => null,
            ]
        );
    }
}
