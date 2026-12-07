<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Package */
class PackageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $pricing = app(\App\Services\Experiences\PackagePricingService::class);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'package_type' => $this->package_type,
            'pricing_type' => $this->pricing_type,
            'base_price' => (float) $this->base_price,
            'display_price' => $pricing->displayPrice($this->resource),
            'currency' => config('wine.currency', 'ZMW'),
            'min_guests' => $this->min_guests,
            'max_guests' => $this->max_guests,
            'duration_minutes' => $this->duration_minutes,
            'cover_image' => $this->cover_image,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category?->id,
                'name' => $this->category?->name,
            ]),
            'location_mode' => $this->location_mode ?? 'at_customer',
            'venue' => $this->resolvesLocationAtVenue()
                ? \App\Support\ExperienceVenue::forPackage($this->resource)
                : null,
            'requirements' => [
                'chef' => (bool) $this->requires_chef,
                'date_time' => (bool) $this->requires_date_time,
                'location' => $this->resolvesLocationAtCustomer() && (bool) $this->requires_location,
                'guest_count' => (bool) $this->requires_guest_count,
                'chef_selection_mode' => $this->chef_selection_mode,
            ],
            'included_items' => $this->whenLoaded('items', function () {
                return $this->items
                    ->where('included', true)
                    ->sortBy('sort_order')
                    ->values()
                    ->map(fn ($item) => [
                        'id' => $item->id,
                        'type' => $item->item_type,
                        'label' => $this->customerFacingItemLabel($item),
                        'quantity' => $item->quantity,
                        'included' => (bool) $item->included,
                    ])
                    ->values();
            }),
            'menus' => $this->whenLoaded('menus', function () {
                return $this->menus->map(fn ($menu) => [
                    'id' => $menu->id,
                    'name' => $menu->name,
                    'description' => $menu->description,
                    'starter' => $menu->starter,
                    'main_course' => $menu->main_course,
                    'dessert' => $menu->dessert,
                    'is_default' => (bool) $menu->pivot->is_default,
                ])->values();
            }),
            'addons' => $this->whenLoaded('experienceAddons', function () {
                return $this->experienceAddons->map(fn ($addon) => [
                    'id' => $addon->id,
                    'name' => $addon->name,
                    'description' => $addon->description,
                    'price' => (float) ($addon->pivot->price_override ?? $addon->price),
                    'currency' => config('wine.currency', 'ZMW'),
                ])->values();
            }),
            // Customers do not pick chefs; names are shared only after ops assigns a booking.
            'fixed_chef' => null,
        ];
    }

    private function customerFacingItemLabel(\App\Models\PackageItem $item): string
    {
        if ($item->item_type === 'chef_service') {
            $title = trim((string) ($item->title ?? ''));

            return $title !== '' ? $title : 'Private chef service';
        }

        return $item->label;
    }
}
