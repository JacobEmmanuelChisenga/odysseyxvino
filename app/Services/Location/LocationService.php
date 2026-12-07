<?php

namespace App\Services\Location;

use App\Models\Address;
use App\Models\DeliveryZone;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LocationService
{
    /**
     * @return array{latitude: float|null, longitude: float|null}
     */
    public function validateCoordinates(?float $latitude, ?float $longitude): array
    {
        if ($latitude === null && $longitude === null) {
            return ['latitude' => null, 'longitude' => null];
        }

        if ($latitude === null || $longitude === null) {
            throw ValidationException::withMessages([
                'latitude' => ['Both latitude and longitude are required when setting map coordinates.'],
            ]);
        }

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            throw ValidationException::withMessages([
                'latitude' => ['Coordinates are outside the valid range.'],
            ]);
        }

        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
        ];
    }

    public function determineDeliveryZone(Address $address): DeliveryZone
    {
        $zones = DeliveryZone::query()
            ->where('status', true)
            ->orderBy('name')
            ->get();

        if ($zones->isEmpty()) {
            throw ValidationException::withMessages([
                'address_id' => ['No delivery zones are configured.'],
            ]);
        }

        $area = $this->normalizeToken($address->area);
        $city = $this->normalizeToken($address->city);

        if ($area) {
            foreach ($zones as $zone) {
                if ($this->zoneMatchesArea($zone, $area)) {
                    return $zone;
                }
            }
        }

        if ($city) {
            foreach ($zones as $zone) {
                $zoneName = $this->normalizeToken($zone->name);
                if ($zoneName === $city) {
                    return $zone;
                }
                if ($zoneName && str_starts_with($zoneName, $city.' ')) {
                    return $zone;
                }
                if ($this->zoneMatchesArea($zone, $city)) {
                    return $zone;
                }
            }
        }

        $fallback = $zones->first(fn (DeliveryZone $zone) => empty($zone->areas));

        if ($fallback) {
            return $fallback;
        }

        throw ValidationException::withMessages([
            'address_id' => ['We could not determine a delivery fee for this address. Update the area or contact support.'],
        ]);
    }

    public function formatAddress(Address $address): string
    {
        return collect([
            $address->label,
            $address->address_line,
            $address->landmark,
            $address->area,
            $address->city,
            $address->province,
        ])->filter()->implode(', ');
    }

    /**
     * @return array{
     *     delivery_address: string,
     *     delivery_latitude: float|null,
     *     delivery_longitude: float|null,
     *     delivery_zone_id: int,
     *     delivery_zone_name: string,
     *     delivery_area: string|null,
     *     delivery_fee: float
     * }
     */
    public function resolveCheckoutLocation(Address $address): array
    {
        $zone = $this->determineDeliveryZone($address);

        return [
            'delivery_address' => $this->formatAddress($address),
            'delivery_latitude' => $address->latitude !== null ? (float) $address->latitude : null,
            'delivery_longitude' => $address->longitude !== null ? (float) $address->longitude : null,
            'delivery_zone_id' => $zone->id,
            'delivery_zone_name' => $zone->name,
            'delivery_area' => $address->area,
            'delivery_fee' => (float) $zone->delivery_fee,
        ];
    }

    private function zoneMatchesArea(DeliveryZone $zone, string $normalizedArea): bool
    {
        $areas = $zone->areas ?? [];

        foreach ($areas as $areaName) {
            if ($this->normalizeToken((string) $areaName) === $normalizedArea) {
                return true;
            }
        }

        return false;
    }

    private function normalizeToken(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Str::lower(trim($value));
    }
}
