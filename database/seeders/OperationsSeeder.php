<?php

namespace Database\Seeders;

use App\Models\DeliveryZone;
use App\Models\Inventory;
use App\Models\Warehouse;
use App\Models\WineVariant;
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
                'status' => false,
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

        $lusaka = Warehouse::query()->where('code', 'LSK')->first()
            ?? Warehouse::query()->where('name', 'Main Warehouse')->first()
            ?? new Warehouse;

        $lusaka->fill([
            'name' => 'Odyssey X Vino – Lusaka',
            'code' => 'LSK',
            'location' => 'Lusaka',
            'city' => 'Lusaka',
            'address' => 'Lusaka, Zambia',
            'latitude' => -15.387526,
            'longitude' => 28.322816,
            'phone' => '260977000100',
            'opens_at' => '08:00',
            'closes_at' => '20:00',
            'delivers' => true,
            'status' => true,
        ])->save();

        $ndola = Warehouse::query()->updateOrCreate(
            ['code' => 'NDL'],
            [
                'name' => 'Odyssey X Vino – Ndola',
                'location' => 'Ndola',
                'city' => 'Ndola',
                'address' => 'Ndola, Copperbelt, Zambia',
                'latitude' => -12.970000,
                'longitude' => 28.640000,
                'phone' => '260977000200',
                'opens_at' => '08:00',
                'closes_at' => '20:00',
                'delivers' => true,
                'status' => true,
            ],
        );

        DeliveryZone::query()->where('name', 'Lusaka Central')->update([
            'warehouse_id' => $lusaka->id,
            'min_radius_km' => 0,
            'max_radius_km' => 8,
        ]);
        DeliveryZone::query()->where('name', 'Lusaka East')->update([
            'warehouse_id' => $lusaka->id,
            'min_radius_km' => 8,
            'max_radius_km' => 25,
        ]);
        DeliveryZone::query()->where('name', 'Ndola')->update([
            'warehouse_id' => $ndola->id,
            'min_radius_km' => 0,
            'max_radius_km' => 20,
        ]);

        foreach (WineVariant::query()->get() as $variant) {
            Inventory::query()->firstOrCreate(
                [
                    'warehouse_id' => $lusaka->id,
                    'wine_variant_id' => $variant->id,
                ],
                [
                    'quantity' => (int) $variant->stock_quantity,
                    'quantity_reserved' => 0,
                ],
            );
        }
    }
}
