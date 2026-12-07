<?php

namespace App\Services\Experiences;

use App\Models\Address;
use App\Models\Chef;
use App\Models\ExperienceBooking;
use App\Models\ExperienceBookingAddon;
use App\Models\Menu;
use App\Models\Package;
use App\Models\User;
use App\Support\ExperienceVenue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExperienceBookingService
{
    public function __construct(
        private readonly PackagePricingService $pricing,
        private readonly ChefAvailabilityService $chefAvailability,
    ) {}

    public function create(User $user, Package $package, array $data): ExperienceBooking
    {
        if (! $package->isPublished()) {
            throw ValidationException::withMessages([
                'package' => ['This package is not available for booking.'],
            ]);
        }

        $guests = (int) ($data['guests'] ?? 1);
        $addonSelections = $data['addons'] ?? [];
        $quote = $this->pricing->quote($package, $guests, $addonSelections);

        if ($quote['requires_quote']) {
            throw ValidationException::withMessages([
                'package' => ['This package requires a custom quote. Contact us to book.'],
            ]);
        }

        $this->validateRequirements($package, $user, $data);

        return DB::transaction(function () use ($user, $package, $data, $guests, $quote, $addonSelections) {
            $chefId = $this->resolveChefId($package, $data);
            $menuId = $this->resolveMenuId($package, $data);
            $assignmentStatus = $this->resolveAssignmentStatus($package, $chefId);
            $travelBuffer = $chefId
                ? (int) (Chef::query()->find($chefId)?->travel_buffer_minutes ?? 60)
                : null;

            if ($chefId && $package->requires_date_time && ! empty($data['booking_date']) && ! empty($data['start_time'])) {
                $chef = Chef::query()->findOrFail($chefId);
                $this->chefAvailability->assertChefCanBeBooked(
                    $chef,
                    $data['booking_date'],
                    $data['start_time'],
                    $package->duration_minutes,
                    $travelBuffer,
                );
            }

            $pricePerPerson = $package->pricing_type === 'per_person' || $package->pricing_type === 'per_unit'
                ? (float) $package->base_price
                : null;

            $locationMode = $package->resolvesLocationAtVenue()
                ? ExperienceVenue::MODE_AT_VENUE
                : ExperienceVenue::MODE_AT_CUSTOMER;

            $addressId = $locationMode === ExperienceVenue::MODE_AT_VENUE
                ? null
                : ($data['address_id'] ?? null);

            $locationNotes = $locationMode === ExperienceVenue::MODE_AT_VENUE
                ? null
                : ($data['location_notes'] ?? null);

            $venueDisplay = $locationMode === ExperienceVenue::MODE_AT_VENUE
                ? ExperienceVenue::displayLabel($package)
                : null;

            $booking = ExperienceBooking::query()->create([
                'booking_number' => $this->generateBookingNumber(),
                'user_id' => $user->id,
                'package_id' => $package->id,
                'chef_id' => $chefId,
                'menu_id' => $menuId,
                'address_id' => $addressId,
                'booking_date' => $data['booking_date'] ?? null,
                'start_time' => $data['start_time'] ?? null,
                'end_time' => $this->resolveEndTime($data['start_time'] ?? null, $package->duration_minutes, $travelBuffer),
                'guests' => $guests,
                'location_notes' => $locationNotes,
                'fulfilment_location_mode' => $locationMode,
                'venue_display' => $venueDisplay,
                'subtotal' => $quote['base_total'],
                'addons_total' => $quote['addons_total'],
                'total' => $quote['total'],
                'pricing_type_snapshot' => $package->pricing_type,
                'base_price_snapshot' => $package->base_price,
                'price_per_person_snapshot' => $pricePerPerson,
                'package_name_snapshot' => $package->name,
                'payment_status' => 'pending',
                'status' => 'pending',
                'assignment_status' => $assignmentStatus,
                'customer_notes' => $data['notes'] ?? null,
                'travel_buffer_minutes' => $travelBuffer,
            ]);

            foreach ($addonSelections as $selection) {
                $addonId = (int) $selection['addon_id'];
                $quantity = max(1, (int) ($selection['quantity'] ?? 1));
                $line = collect($quote['addons'])->firstWhere('addon_id', $addonId);

                if (! $line) {
                    continue;
                }

                ExperienceBookingAddon::query()->create([
                    'experience_booking_id' => $booking->id,
                    'experience_addon_id' => $addonId,
                    'name_snapshot' => $line['name'],
                    'quantity' => $quantity,
                    'price_snapshot' => $line['unit_price'],
                ]);
            }

            return $booking->fresh(['package', 'chef', 'menu', 'address', 'addons']);
        });
    }

    private function validateRequirements(Package $package, User $user, array $data): void
    {
        if ($package->requires_guest_count && empty($data['guests'])) {
            throw ValidationException::withMessages(['guests' => ['Guest count is required.']]);
        }

        if ($package->requires_date_time) {
            if (empty($data['booking_date'])) {
                throw ValidationException::withMessages(['booking_date' => ['Booking date is required.']]);
            }
            if (empty($data['start_time'])) {
                throw ValidationException::withMessages(['start_time' => ['Start time is required.']]);
            }
        }

        if ($package->resolvesLocationAtCustomer() && $package->requires_location) {
            $hasAddress = ! empty($data['address_id'])
                && Address::query()->where('user_id', $user->id)->whereKey($data['address_id'])->exists();
            $hasNotes = filled($data['location_notes'] ?? null);

            if (! $hasAddress && ! $hasNotes) {
                throw ValidationException::withMessages([
                    'location' => ['Choose a saved address or describe where we should come.'],
                ]);
            }
        }

        // Customers never select chefs. Owners/staff assign after booking when required.
    }

    /**
     * Staff assigns (or clears) a chef on an experience booking.
     */
    public function assignChef(ExperienceBooking $booking, ?int $chefId): ExperienceBooking
    {
        $booking->loadMissing('package');
        $package = $booking->package;

        if (! $package?->requires_chef) {
            $booking->forceFill([
                'chef_id' => null,
                'assignment_status' => 'not_required',
                'travel_buffer_minutes' => null,
            ])->save();

            return $booking->fresh(['chef', 'package']);
        }

        if ($chefId === null) {
            $booking->forceFill([
                'chef_id' => null,
                'assignment_status' => 'awaiting_assignment',
                'travel_buffer_minutes' => null,
            ])->save();

            if ($booking->payment_status === 'paid' && $booking->status === 'confirmed') {
                $booking->forceFill(['status' => 'awaiting_chef'])->save();
            }

            return $booking->fresh(['chef', 'package']);
        }

        $chef = Chef::query()->whereKey($chefId)->where('status', 'available')->first();
        if (! $chef) {
            throw ValidationException::withMessages(['chef_id' => ['Selected chef is not available.']]);
        }

        $travelBuffer = (int) ($chef->travel_buffer_minutes ?? 60);

        if ($package->requires_date_time && $booking->booking_date && $booking->start_time) {
            $this->chefAvailability->assertChefCanBeBooked(
                $chef,
                $booking->booking_date->toDateString(),
                (string) $booking->start_time,
                $package->duration_minutes,
                $travelBuffer,
                $booking->id,
            );
        }

        $booking->forceFill([
            'chef_id' => $chef->id,
            'assignment_status' => 'assigned',
            'travel_buffer_minutes' => $travelBuffer,
            'end_time' => $this->resolveEndTime(
                $booking->start_time ? (string) $booking->start_time : null,
                $package->duration_minutes,
                $travelBuffer,
            ),
        ])->save();

        if ($booking->payment_status === 'paid' && in_array($booking->status, ['awaiting_chef', 'pending'], true)) {
            $booking->forceFill(['status' => 'confirmed'])->save();
        }

        return $booking->fresh(['chef', 'package']);
    }

    private function resolveChefId(Package $package, array $data): ?int
    {
        if (! $package->requires_chef) {
            return null;
        }

        if ($package->chef_selection_mode === 'fixed') {
            return $package->fixed_chef_id;
        }

        // platform_assigns (and legacy customer_chooses): staff assigns later
        return null;
    }

    private function resolveAssignmentStatus(Package $package, ?int $chefId): string
    {
        if (! $package->requires_chef) {
            return 'not_required';
        }

        if ($chefId) {
            return 'assigned';
        }

        return 'awaiting_assignment';
    }

    private function resolveMenuId(Package $package, array $data): ?int
    {
        $package->loadMissing('menus');

        if ($package->menus->isEmpty()) {
            return null;
        }

        if (! empty($data['menu_id'])) {
            $menu = $package->menus->firstWhere('id', (int) $data['menu_id']);
            if (! $menu) {
                throw ValidationException::withMessages(['menu_id' => ['Selected menu is not available for this package.']]);
            }

            return $menu->id;
        }

        $default = $package->menus->first(fn ($m) => $m->pivot->is_default) ?? $package->menus->first();

        return $default?->id;
    }

    private function resolveEndTime(?string $startTime, ?int $durationMinutes, ?int $travelBufferMinutes = null): ?string
    {
        if (! $startTime || ! $durationMinutes) {
            return null;
        }

        $totalMinutes = $durationMinutes + ($travelBufferMinutes ?? 0);

        return date('H:i:s', strtotime($startTime) + ($totalMinutes * 60));
    }

    private function generateBookingNumber(): string
    {
        do {
            $number = 'EXP-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (ExperienceBooking::query()->where('booking_number', $number)->exists());

        return $number;
    }
}
