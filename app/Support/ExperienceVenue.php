<?php

namespace App\Support;

use App\Models\Package;

class ExperienceVenue
{
    public const MODE_AT_CUSTOMER = 'at_customer';

    public const MODE_AT_VENUE = 'at_venue';

    /**
     * @return array{
     *     name: string,
     *     address_line: string,
     *     area: string|null,
     *     city: string|null,
     *     province: string|null,
     *     directions: string|null,
     *     formatted_address: string
     * }
     */
    public static function forPackage(Package $package): array
    {
        $defaults = config('experiences.venue', []);

        $name = filled($package->venue_name) ? (string) $package->venue_name : (string) ($defaults['name'] ?? 'Odyssey X Vino');
        $addressLine = filled($package->venue_address_line)
            ? (string) $package->venue_address_line
            : (string) ($defaults['address_line'] ?? '');
        $area = filled($package->venue_area) ? (string) $package->venue_area : ($defaults['area'] ?? null);
        $city = filled($package->venue_city) ? (string) $package->venue_city : ($defaults['city'] ?? null);
        $province = (string) ($defaults['province'] ?? 'Lusaka');
        $directions = filled($package->venue_directions)
            ? (string) $package->venue_directions
            : ($defaults['directions'] ?? null);

        $formatted = collect([$name, $addressLine, $area, $city, $province])
            ->filter(fn ($part) => filled($part))
            ->implode(', ');

        return [
            'name' => $name,
            'address_line' => $addressLine,
            'area' => $area,
            'city' => $city,
            'province' => $province,
            'directions' => $directions,
            'formatted_address' => $formatted,
        ];
    }

    public static function displayLabel(Package $package): string
    {
        return self::forPackage($package)['formatted_address'];
    }
}