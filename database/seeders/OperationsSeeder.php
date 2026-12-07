<?php

namespace Database\Seeders;

use App\Models\DeliveryZone;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class OperationsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            [
                'name' => 'Lusaka Central',
                'delivery_fee' => 35,
                'areas' => ['CBD', 'Longacres', 'Ridgeway', 'Kabulonga', 'Roma', 'Woodlands'],
                'estimated_delivery_minutes_min' => 45,
                'estimated_delivery_minutes_max' => 75,
                'status' => true,
            ],
            [
                'name' => 'Lusaka East',
                'delivery_fee' => 45,
                'areas' => ['Chelstone', 'Avondale', 'Roma', 'Munali', 'Ibex Hill'],
                'estimated_delivery_minutes_min' => 60,
                'estimated_delivery_minutes_max' => 90,
                'status' => true,
            ],
            [
                'name' => 'Kitwe',
                'delivery_fee' => 60,
                'areas' => ['Kitwe', 'Nkana', 'Riverside'],
                'estimated_delivery_minutes_min' => 90,
                'estimated_delivery_minutes_max' => 120,
                'status' => true,
            ],
            [
                'name' => 'Ndola',
                'delivery_fee' => 55,
                'areas' => ['Ndola', 'Kansenshi', 'Northrise', 'Itawa', 'Masala', 'Chipulukusu'],
                'estimated_delivery_minutes_min' => 60,
                'estimated_delivery_minutes_max' => 100,
                'status' => true,
            ],
        ] as $zone) {
            DeliveryZone::query()->updateOrCreate(
                ['name' => $zone['name']],
                $zone,
            );
        }

        Warehouse::query()->updateOrCreate(
            ['name' => 'Main Warehouse'],
            [
                'location' => 'Lusaka',
                'manager_id' => null,
                'status' => true,
            ],
        );
    }
}
