<?php

namespace App\Services\Experiences;

use App\Models\ExperienceBooking;
use App\Support\Audit;
use Illuminate\Validation\ValidationException;

class ChefBookingService
{
    /**
     * @var array<string, list<string>>
     */
    private array $statusFlow = [
        'pending' => ['confirmed', 'cancelled'],
        'paid' => ['confirmed', 'cancelled'],
        'awaiting_chef' => ['confirmed', 'cancelled'],
        'confirmed' => ['preparing', 'cancelled'],
        'preparing' => ['on_the_way'],
        'on_the_way' => ['arrived'],
        'arrived' => ['in_progress'],
        'in_progress' => ['completed'],
    ];

    public function accept(ExperienceBooking $booking): ExperienceBooking
    {
        $booking->assignment_status = 'accepted';

        return $this->advance($booking, 'confirmed');
    }

    public function decline(ExperienceBooking $booking): ExperienceBooking
    {
        $booking->assignment_status = 'declined';

        return $this->advance($booking, 'cancelled');
    }

    public function markPreparing(ExperienceBooking $booking): ExperienceBooking
    {
        return $this->advance($booking, 'preparing');
    }

    public function markOnTheWay(ExperienceBooking $booking): ExperienceBooking
    {
        return $this->advance($booking, 'on_the_way');
    }

    public function markArrived(ExperienceBooking $booking): ExperienceBooking
    {
        return $this->advance($booking, 'arrived');
    }

    public function markStarted(ExperienceBooking $booking): ExperienceBooking
    {
        return $this->advance($booking, 'in_progress');
    }

    public function markCompleted(ExperienceBooking $booking): ExperienceBooking
    {
        return $this->advance($booking, 'completed');
    }

    private function advance(ExperienceBooking $booking, string $nextStatus): ExperienceBooking
    {
        $allowed = $this->statusFlow[$booking->status] ?? [];

        if ($booking->status !== $nextStatus && ! in_array($nextStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => ["Cannot move this booking from {$booking->status} to {$nextStatus}."],
            ]);
        }

        $from = $booking->status;
        $booking->status = $nextStatus;
        $booking->save();

        Audit::log(
            'experience_booking.status_updated',
            $booking,
            "Booking marked {$nextStatus}",
            ['status' => $from, 'assignment_status' => $booking->getOriginal('assignment_status')],
            ['status' => $nextStatus, 'assignment_status' => $booking->assignment_status],
        );

        return $booking->fresh(['user', 'chef', 'menu', 'addons', 'address']);
    }
}
