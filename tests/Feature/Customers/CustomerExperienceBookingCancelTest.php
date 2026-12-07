<?php

namespace Tests\Feature\Customers;

use App\Models\Package;
use App\Models\PackageCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerExperienceBookingCancelTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_cancel_unpaid_experience_booking(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $package = $this->makePackage();

        $bookingId = $this->withToken($token)
            ->postJson("/api/v1/packages/{$package->id}/bookings", [
                'guests' => 2,
                'booking_date' => now()->addWeek()->toDateString(),
                'start_time' => '19:00',
                'location_notes' => 'Lusaka',
            ])
            ->assertCreated()
            ->json('booking.id');

        $this->withToken($token)
            ->postJson("/api/v1/experience-bookings/{$bookingId}/cancel")
            ->assertOk()
            ->assertJsonPath('booking.status', 'cancelled')
            ->assertJsonPath('booking.payment_status', 'failed');
    }

    public function test_customer_can_cancel_paid_experience_booking_with_refund(): void
    {
        config(['lenco.mock_mode' => true]);

        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $package = $this->makePackage();

        $bookingId = $this->withToken($token)
            ->postJson("/api/v1/packages/{$package->id}/bookings", [
                'guests' => 2,
                'booking_date' => now()->addWeek()->toDateString(),
                'start_time' => '19:00',
                'location_notes' => 'Lusaka',
            ])
            ->assertCreated()
            ->json('booking.id');

        \App\Models\Payment::query()->create([
            'experience_booking_id' => $bookingId,
            'user_id' => $user->id,
            'payment_method' => 'mtn_momo',
            'provider' => 'mtn',
            'phone' => '260977000111',
            'transaction_reference' => 'PAY-EXP-CAN-'.uniqid(),
            'amount' => 1000,
            'currency' => 'ZMW',
            'status' => 'successful',
            'paid_at' => now(),
        ]);

        \App\Models\ExperienceBooking::query()->whereKey($bookingId)->update([
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);

        $this->withToken($token)
            ->postJson("/api/v1/experience-bookings/{$bookingId}/cancel")
            ->assertOk()
            ->assertJsonPath('booking.status', 'cancelled')
            ->assertJsonPath('booking.payment_status', 'refunded');
    }

    public function test_customer_cannot_cancel_paid_experience_booking_once_in_progress(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $package = $this->makePackage();

        $bookingId = $this->withToken($token)
            ->postJson("/api/v1/packages/{$package->id}/bookings", [
                'guests' => 2,
                'booking_date' => now()->addWeek()->toDateString(),
                'start_time' => '19:00',
                'location_notes' => 'Lusaka',
            ])
            ->assertCreated()
            ->json('booking.id');

        \App\Models\ExperienceBooking::query()->whereKey($bookingId)->update([
            'payment_status' => 'paid',
            'status' => 'in_progress',
        ]);

        $this->withToken($token)
            ->postJson("/api/v1/experience-bookings/{$bookingId}/cancel")
            ->assertStatus(422);
    }

    private function makePackage(): Package
    {
        $category = PackageCategory::query()->create([
            'name' => 'Test',
            'slug' => 'test',
            'status' => true,
        ]);

        return Package::query()->create([
            'package_category_id' => $category->id,
            'name' => 'Test dining',
            'slug' => 'test-dining',
            'package_type' => 'chef_experience',
            'pricing_type' => 'per_person',
            'base_price' => 500,
            'min_guests' => 2,
            'max_guests' => 8,
            'status' => 'active',
            'requires_chef' => true,
            'requires_date_time' => true,
            'requires_location' => true,
            'requires_guest_count' => true,
            'chef_selection_mode' => 'platform_assigns',
        ]);
    }
}