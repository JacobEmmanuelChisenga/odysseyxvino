<?php

namespace App\Services\Experiences;

use App\Models\ExperienceAddon;
use App\Models\Package;
use Illuminate\Validation\ValidationException;

class PackagePricingService
{
    /**
     * @param  array<int, array{addon_id: int, quantity?: int}>  $addonSelections
     */
    public function quote(Package $package, int $guests, array $addonSelections = []): array
    {
        $package->loadMissing(['experienceAddons', 'items']);

        if ($package->requires_guest_count || $package->min_guests || $package->max_guests) {
            $this->assertGuestCount($package, $guests);
        }

        if ($package->pricing_type === 'custom_quote') {
            return [
                'pricing_type' => $package->pricing_type,
                'currency' => config('wine.currency', 'ZMW'),
                'guests' => $guests,
                'base_total' => 0,
                'addons_total' => 0,
                'total' => 0,
                'requires_quote' => true,
                'display_price' => 'Request quote',
                'addons' => [],
            ];
        }

        $baseTotal = $this->calculateBaseTotal($package, $guests);
        $addonsBreakdown = $this->calculateAddons($package, $addonSelections);
        $addonsTotal = collect($addonsBreakdown)->sum(fn ($row) => $row['line_total']);

        $total = round($baseTotal + $addonsTotal, 2);

        return [
            'pricing_type' => $package->pricing_type,
            'currency' => config('wine.currency', 'ZMW'),
            'guests' => $guests,
            'base_price' => (float) $package->base_price,
            'base_total' => $baseTotal,
            'addons_total' => $addonsTotal,
            'total' => $total,
            'requires_quote' => false,
            'display_price' => $this->displayPrice($package),
            'addons' => $addonsBreakdown,
        ];
    }

    public function calculateBaseTotal(Package $package, int $guests): float
    {
        $base = (float) $package->base_price;

        return match ($package->pricing_type) {
            'fixed', 'starting_from' => round($base, 2),
            'per_person', 'per_unit' => round($base * max($guests, 1), 2),
            'custom_quote' => 0,
            default => round($base, 2),
        };
    }

    public function displayPrice(Package $package): string
    {
        $currency = config('wine.currency', 'ZMW');
        $price = number_format((float) $package->base_price, 2);

        return match ($package->pricing_type) {
            'per_person', 'per_unit' => "{$currency} {$price} / person",
            'starting_from' => "From {$currency} {$price}",
            'custom_quote' => 'Request quote',
            default => "{$currency} {$price}",
        };
    }

    /**
     * @param  array<int, array{addon_id: int, quantity?: int}>  $addonSelections
     */
    private function calculateAddons(Package $package, array $addonSelections): array
    {
        $rows = [];

        foreach ($addonSelections as $selection) {
            $addonId = (int) ($selection['addon_id'] ?? 0);
            $quantity = max(1, (int) ($selection['quantity'] ?? 1));

            $pivot = $package->experienceAddons->firstWhere('id', $addonId);
            if (! $pivot || ! $pivot->pivot->is_available) {
                throw ValidationException::withMessages([
                    'addons' => ["Add-on #{$addonId} is not available for this package."],
                ]);
            }

            $unit = $pivot->pivot->price_override !== null
                ? (float) $pivot->pivot->price_override
                : (float) $pivot->price;

            $rows[] = [
                'addon_id' => $addonId,
                'name' => $pivot->name,
                'quantity' => $quantity,
                'unit_price' => $unit,
                'line_total' => round($unit * $quantity, 2),
            ];
        }

        return $rows;
    }

    private function assertGuestCount(Package $package, int $guests): void
    {
        if ($package->min_guests && $guests < $package->min_guests) {
            throw ValidationException::withMessages([
                'guests' => ["Minimum {$package->min_guests} guests required."],
            ]);
        }

        if ($package->max_guests && $guests > $package->max_guests) {
            throw ValidationException::withMessages([
                'guests' => ["Maximum {$package->max_guests} guests allowed."],
            ]);
        }
    }
}
