<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class StaffUsersSeeder extends Seeder
{
    public function run(): void
    {
        $staff = [
            [
                'role' => 'super_admin',
                'name' => 'Store Admin',
                'email' => 'admin@winedelivery.zm',
                'phone' => '260970000001',
                'password' => 'Admin@12345',
            ],
            [
                'role' => 'admin',
                'name' => 'Operations Admin',
                'email' => 'manager@winedelivery.zm',
                'phone' => '260970000002',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'operations',
                'name' => 'Ops Lead',
                'email' => 'operations@winedelivery.zm',
                'phone' => '260970000003',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'store_staff',
                'name' => 'Store Staff',
                'email' => 'store@winedelivery.zm',
                'phone' => '260970000004',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'warehouse',
                'name' => 'Warehouse Lead',
                'email' => 'warehouse@winedelivery.zm',
                'phone' => '260970000005',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'finance',
                'name' => 'Finance Officer',
                'email' => 'finance@winedelivery.zm',
                'phone' => '260970000006',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'experience_coordinator',
                'name' => 'Experiences Lead',
                'email' => 'experiences@winedelivery.zm',
                'phone' => '260970000007',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'moderator',
                'name' => 'Community Moderator',
                'email' => 'community@winedelivery.zm',
                'phone' => '260970000008',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'driver',
                'name' => 'Delivery Driver',
                'email' => 'driver@winedelivery.zm',
                'phone' => '260970000009',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'chef',
                'name' => 'Chef James Banda',
                'email' => 'chef@winedelivery.zm',
                'phone' => '260970000010',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'chef',
                'name' => 'Chef Sarah Mwila',
                'email' => 'sarah.mwila@winedelivery.zm',
                'phone' => '260970000011',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'chef',
                'name' => 'Chef Michael Phiri',
                'email' => 'michael.phiri@winedelivery.zm',
                'phone' => '260970000012',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'chef',
                'name' => 'Chef Natasha Tembo',
                'email' => 'natasha.tembo@winedelivery.zm',
                'phone' => '260970000013',
                'password' => 'Staff@12345',
            ],
            [
                'role' => 'chef',
                'name' => 'Chef Daniel Zulu',
                'email' => 'daniel.zulu@winedelivery.zm',
                'phone' => '260970000014',
                'password' => 'Staff@12345',
            ],
        ];

        foreach ($staff as $row) {
            User::query()->updateOrCreate(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    'phone' => $row['phone'],
                    'password' => $row['password'],
                    'pin' => '1234',
                    'user_type' => 'staff',
                    'role' => $row['role'],
                    'status' => true,
                    'failed_pin_attempts' => 0,
                    'pin_locked_until' => null,
                ],
            );
        }
    }
}
