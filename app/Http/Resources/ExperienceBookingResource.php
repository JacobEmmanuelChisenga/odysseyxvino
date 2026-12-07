<?php

namespace App\Http\Resources;

use App\Services\Experiences\ExperienceBookingCancellationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ExperienceBooking */
class ExperienceBookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_number' => $this->booking_number,
            'package_id' => $this->package_id,
            'package_name' => $this->package_name_snapshot,
            'guests' => $this->guests,
            'booking_date' => optional($this->booking_date)?->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'subtotal' => (float) $this->subtotal,
            'addons_total' => (float) $this->addons_total,
            'total' => (float) $this->total,
            'currency' => config('wine.currency', 'ZMW'),
            'payment_status' => $this->payment_status,
            'status' => $this->status,
            'can_cancel' => app(ExperienceBookingCancellationService::class)->customerMayCancel($this->resource),
            'assignment_status' => $this->assignment_status,
            'location_notes' => $this->location_notes,
            'fulfilment_location_mode' => $this->fulfilment_location_mode ?? 'at_customer',
            'venue_display' => $this->venue_display,
            'chef' => $this->whenLoaded('chef', fn () => $this->chef ? [
                'id' => $this->chef->id,
                'name' => $this->chef->name,
            ] : null),
            'menu' => $this->whenLoaded('menu', fn () => $this->menu ? [
                'id' => $this->menu->id,
                'name' => $this->menu->name,
            ] : null),
            'addons' => $this->whenLoaded('addons', function () {
                return $this->addons->map(fn ($row) => [
                    'name' => $row->name_snapshot,
                    'quantity' => $row->quantity,
                    'price' => (float) $row->price_snapshot,
                ])->values();
            }),
            'created_at' => optional($this->created_at)?->toIso8601String(),
        ];
    }
}
