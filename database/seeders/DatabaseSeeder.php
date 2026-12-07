<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            AdminUserSeeder::class,
            StaffUsersSeeder::class,
            CategoryBrandRegionSeeder::class,
            WineSeeder::class,
            ChatRoomSeeder::class,
            CommunityPostSeeder::class,
            OrderSeeder::class,
            SettingSeeder::class,
            OperationsSeeder::class,
            PackageSeeder::class,
            ChefStaffSeeder::class,
            DeliveryTimeSlotSeeder::class,
            ChefAvailabilitySeeder::class,
        ]);
    }
}
