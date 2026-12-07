<?php

namespace App\Services\Experiences;

use App\Models\Chef;
use App\Models\ChefAvailability;
use App\Models\ChefUnavailability;
use App\Models\ExperienceBooking;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ChefAvailabilityService
{
    public function assertChefCanBeBooked(
        Chef $chef,
        string $date,
        string $startTime,
        ?int $durationMinutes,
        ?int $travelBufferMinutes = null,
        ?int $ignoreBookingId = null,
    ): void {
        if ($chef->status !== 'available') {
            throw ValidationException::withMessages([
                'chef_id' => ['Selected chef is not available.'],
            ]);
        }

        $buffer = $travelBufferMinutes ?? (int) ($chef->travel_buffer_minutes ?? 60);
        $duration = $durationMinutes ?? 180;
        $start = Carbon::parse("{$date} {$startTime}");
        $serviceEnd = $start->copy()->addMinutes($duration);
        $occupiedEnd = $start->copy()->addMinutes($duration + $buffer);

        $hasUnavailability = ChefUnavailability::query()
            ->where('chef_id', $chef->id)
            ->whereDate('date', $date)
            ->where(function ($query) use ($start, $occupiedEnd) {
                $occupiedEndTime = $occupiedEnd->format('H:i:s');
                $startTime = $start->format('H:i:s');
                $query->where('start_time', '<', $occupiedEndTime)
                    ->where('end_time', '>', $startTime);
            })
            ->exists();

        if ($hasUnavailability) {
            throw ValidationException::withMessages([
                'chef_id' => ['This chef is not available for the selected date and time.'],
            ]);
        }

        $dayOfWeek = $start->dayOfWeek;
        $time = $start->format('H:i:s');
        $serviceEndTime = $serviceEnd->format('H:i:s');

        $hasDateWindow = ChefAvailability::query()
            ->where('chef_id', $chef->id)
            ->whereDate('date', $date)
            ->where('start_time', '<=', $time)
            ->where('end_time', '>=', $serviceEndTime)
            ->exists();

        $hasWeeklyWindow = ChefAvailability::query()
            ->where('chef_id', $chef->id)
            ->whereNull('date')
            ->where('day_of_week', $dayOfWeek)
            ->where('start_time', '<=', $time)
            ->where('end_time', '>=', $serviceEndTime)
            ->exists();

        if (! $hasDateWindow && ! $hasWeeklyWindow) {
            throw ValidationException::withMessages([
                'chef_id' => ['This chef is not scheduled to work during the selected time.'],
            ]);
        }

        $conflict = ExperienceBooking::query()
            ->where('chef_id', $chef->id)
            ->when($ignoreBookingId, fn ($query) => $query->whereKeyNot($ignoreBookingId))
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['pending', 'paid', 'awaiting_chef', 'confirmed', 'preparing', 'in_progress'])
            ->where(function ($query) use ($start, $occupiedEnd, $buffer) {
                $occupiedEndTime = $occupiedEnd->format('H:i:s');
                $windowStartTime = $start->copy()->subMinutes($buffer)->format('H:i:s');
                $query->where('start_time', '<', $occupiedEndTime)
                    ->where('end_time', '>', $windowStartTime);
            })
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'chef_id' => ['This chef is already booked for the selected date and time.'],
            ]);
        }
    }
}
