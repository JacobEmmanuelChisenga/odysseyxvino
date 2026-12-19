<?php

namespace Tests\Concerns;

use App\Models\DeliveryZone;
use App\Models\Inventory;
use App\Models\Warehouse;
use App\Models\WineVariant;

trait SeedsDispatchStock
{
    protected function seedDispatchStock(WineVariant $variant, DeliveryZone $zone, int $quantity): void
    {
        $warehouse = Warehouse::query()->updateOrCreate(
            ['code' => 'LSK'],
            [
                'name' => 'Odyssey X Vino – Lusaka',
                'city' => 'Lusaka',
                'latitude' => -15.387526,
                'longitude' => 28.322816,
                'delivers' => true,
                'status' => true,
            ],
        );

        $zone->forceFill([
            'warehouse_id' => $warehouse->id,
            'min_radius_km' => 0,
            'max_radius_km' => 800,
            'status' => true,
        ])->save();

        Inventory::query()->updateOrCreate(
            [
                'warehouse_id' => $warehouse->id,
                'wine_variant_id' => $variant->id,
            ],
            [
                'quantity' => $quantity,
                'quantity_reserved' => 0,
            ],
        );
    }

    /**
     * @return array{latitude: float, longitude: float}
     */
    protected function lusakaPin(): array
    {
        return [
            'latitude' => -15.400000,
            'longitude' => 28.330000,
        ];
    }
}
