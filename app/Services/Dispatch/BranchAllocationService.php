<?php

namespace App\Services\Dispatch;

use App\Models\DeliveryZone;
use App\Models\Warehouse;

class BranchAllocationService
{
    public function __construct(
        private readonly GeoDistance $distance,
        private readonly BranchInventoryService $inventory,
    ) {}

    /**
     * Nearest active branch that delivers to the pin and can fulfil every line.
     *
     * @param  list<array{wine_variant_id: int, quantity: int, label?: string}>  $lines
     * @return array{warehouse: Warehouse, zone: DeliveryZone, distance_km: float}|null
     */
    public function findEligible(float $latitude, float $longitude, array $lines): ?array
    {
        if ($lines === []) {
            return null;
        }

        $warehouses = Warehouse::query()
            ->where('status', true)
            ->where('delivers', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with(['deliveryZones' => fn ($query) => $query->where('status', true)])
            ->get();

        $eligible = [];

        foreach ($warehouses as $warehouse) {
            $km = $this->distance->kilometres(
                (float) $warehouse->latitude,
                (float) $warehouse->longitude,
                $latitude,
                $longitude,
            );

            $zone = $this->zoneForDistance($warehouse, $km);
            if (! $zone) {
                continue;
            }

            if (! $this->inventory->canFulfil($warehouse, $lines)) {
                continue;
            }

            $eligible[] = [
                'warehouse' => $warehouse,
                'zone' => $zone,
                'distance_km' => $km,
            ];
        }

        usort($eligible, function (array $a, array $b) {
            $distanceComparison = $a['distance_km'] <=> $b['distance_km'];

            if ($distanceComparison !== 0) {
                return $distanceComparison;
            }

            return strcmp((string) $a['warehouse']->code, (string) $b['warehouse']->code);
        });

        return $eligible[0] ?? null;
    }

    private function zoneForDistance(Warehouse $warehouse, float $km): ?DeliveryZone
    {
        return $warehouse->deliveryZones
            ->filter(function (DeliveryZone $zone) use ($km) {
                if ($zone->min_radius_km === null || $zone->max_radius_km === null) {
                    return false;
                }

                return (float) $zone->min_radius_km <= $km && $km < (float) $zone->max_radius_km;
            })
            ->sortBy('min_radius_km')
            ->first();
    }
}
