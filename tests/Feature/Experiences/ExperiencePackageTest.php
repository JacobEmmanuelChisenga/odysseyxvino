<?php

namespace Tests\Feature\Experiences;

use App\Models\ExperienceBooking;
use App\Models\Chef;
use App\Models\ChefAvailability;
use App\Models\ExperienceAddon;
use App\Models\Menu;
use App\Models\Package;
use App\Models\PackageCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ExperiencePackageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_browse_and_quote_active_packages(): void
    {
        $package = $this->makeRomanticDinnerPackage();

        $this->getJson('/api/v1/packages')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Romantic Dinner Experience');

        $this->getJson("/api/v1/packages/{$package->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Romantic Dinner Experience')
            ->assertJsonPath('data.pricing_type', 'per_person')
            ->assertJsonPath('data.requirements.chef', true)
            ->assertJsonPath('data.fixed_chef', null);

        $this->postJson("/api/v1/packages/{$package->id}/quote", [
            'guests' => 4,
            'addons' => [
                ['addon_id' => $package->experienceAddons->first()->id, 'quantity' => 1],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('quote.guests', 4)
            ->assertJsonPath('quote.base_total', 6000)
            ->assertJsonPath('quote.addons_total', 250)
            ->assertJsonPath('quote.total', 6250);
    }

    public function test_quote_total_scales_with_guests_for_per_person_packages(): void
    {
        $package = $this->makeRomanticDinnerPackage();

        $two = $this->postJson("/api/v1/packages/{$package->id}/quote", ['guests' => 2])
            ->assertOk()
            ->json('quote.total');

        $four = $this->postJson("/api/v1/packages/{$package->id}/quote", ['guests' => 4])
            ->assertOk()
            ->json('quote.total');

        $this->assertSame(3000.0, (float) $two);
        $this->assertSame(6000.0, (float) $four);
        $this->assertGreaterThan($two, $four);
    }

    public function test_package_api_hides_named_chef_in_included_items(): void
    {
        $package = $this->makeRomanticDinnerPackage();
        $chef = Chef::query()->firstOrFail();

        $package->items()->create([
            'item_type' => 'chef_service',
            'chef_id' => $chef->id,
            'title' => 'Private chef',
            'quantity' => 1,
            'included' => true,
            'sort_order' => 1,
        ]);

        $response = $this->getJson("/api/v1/packages/{$package->id}")
            ->assertOk()
            ->json('data.included_items');

        $this->assertNotEmpty($response);
        $this->assertSame('Private chef', $response[0]['label']);
        $this->assertStringNotContainsString('James', $response[0]['label']);
    }

    public function test_venue_package_exposes_venue_and_books_without_customer_address(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $package = $this->makeVenueTastingPackage();

        $this->getJson("/api/v1/packages/{$package->id}")
            ->assertOk()
            ->assertJsonPath('data.location_mode', 'at_venue')
            ->assertJsonPath('data.venue.name', config('experiences.venue.name'))
            ->assertJsonPath('data.requirements.location', false);

        $bookingId = $this->withToken($token)
            ->postJson("/api/v1/packages/{$package->id}/bookings", [
                'guests' => 2,
                'booking_date' => now()->addWeek()->toDateString(),
                'start_time' => '15:00',
            ])
            ->assertCreated()
            ->assertJsonPath('booking.fulfilment_location_mode', 'at_venue')
            ->json('booking.id');

        $this->assertDatabaseHas('experience_bookings', [
            'id' => $bookingId,
            'address_id' => null,
            'fulfilment_location_mode' => 'at_venue',
        ]);

        $this->assertNotNull(
            ExperienceBooking::query()->find($bookingId)?->venue_display
        );
    }

    public function test_customer_can_book_experience_and_pay_with_momo(): void
    {
        Config::set('lenco.mock_mode', true);
        Config::set('lenco.currency', 'ZMW');

        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $package = $this->makeRomanticDinnerPackage();
        $chef = Chef::query()->first();
        $menu = Menu::query()->first();
        $addon = ExperienceAddon::query()->first();

        $bookingId = $this->withToken($token)
            ->postJson("/api/v1/packages/{$package->id}/bookings", [
                'guests' => 2,
                'menu_id' => $menu->id,
                'booking_date' => now()->addWeek()->toDateString(),
                'start_time' => '19:00',
                'location_notes' => 'Ibex Hill, Lusaka',
                'addons' => [
                    ['addon_id' => $addon->id, 'quantity' => 1],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('booking.guests', 2)
            ->assertJsonPath('booking.total', 3250)
            ->assertJsonPath('booking.payment_status', 'pending')
            ->assertJsonPath('booking.assignment_status', 'awaiting_assignment')
            ->assertJsonPath('booking.chef_id', null)
            ->json('booking.id');

        $this->withToken($token)
            ->getJson('/api/v1/experience-bookings')
            ->assertOk()
            ->assertJsonPath('data.0.id', $bookingId);

        $payment = $this->withToken($token)
            ->postJson('/api/v1/payments/collections/request', [
                'phone' => '0977888001',
                'experience_booking_id' => $bookingId,
            ])
            ->assertCreated()
            ->json('payment.transaction_reference');

        $this->withToken($token)
            ->postJson("/api/v1/payments/collections/{$payment}/mock-resolve", [
                'result' => 'successful',
            ])
            ->assertOk()
            ->assertJsonPath('payment.status', 'successful');

        $this->assertDatabaseHas('experience_bookings', [
            'id' => $bookingId,
            'payment_status' => 'paid',
            'status' => 'awaiting_chef',
            'assignment_status' => 'awaiting_assignment',
            'chef_id' => null,
            'price_per_person_snapshot' => 1500,
            'total' => 3250,
        ]);

        app(\App\Services\Experiences\ExperienceBookingService::class)
            ->assignChef(\App\Models\ExperienceBooking::query()->findOrFail($bookingId), $chef->id);

        $this->assertDatabaseHas('experience_bookings', [
            'id' => $bookingId,
            'chef_id' => $chef->id,
            'assignment_status' => 'assigned',
            'status' => 'confirmed',
        ]);
    }

    private function makeRomanticDinnerPackage(): Package
    {
        $category = PackageCategory::query()->create([
            'name' => 'Private Dining',
            'slug' => 'private-dining',
            'status' => true,
        ]);

        $chef = Chef::query()->create([
            'name' => 'James Banda',
            'status' => 'available',
            'rating' => 4.8,
            'travel_buffer_minutes' => 60,
        ]);

        foreach (range(0, 6) as $dayOfWeek) {
            ChefAvailability::query()->create([
                'chef_id' => $chef->id,
                'day_of_week' => $dayOfWeek,
                'date' => null,
                'start_time' => '09:00:00',
                'end_time' => '23:00:00',
            ]);
        }

        $menu = Menu::query()->create([
            'name' => 'Steak Dinner',
            'slug' => 'steak-dinner',
            'starter' => 'Bruschetta',
            'main_course' => 'Grilled beef',
            'dessert' => 'Chocolate mousse',
            'status' => true,
        ]);

        $addon = ExperienceAddon::query()->create([
            'name' => 'Flowers',
            'price' => 250,
            'status' => true,
        ]);

        $package = Package::query()->create([
            'package_category_id' => $category->id,
            'name' => 'Romantic Dinner Experience',
            'slug' => 'romantic-dinner-experience',
            'short_description' => 'Private dining at home',
            'package_type' => 'chef_experience',
            'pricing_type' => 'per_person',
            'base_price' => 1500,
            'min_guests' => 2,
            'max_guests' => 8,
            'duration_minutes' => 180,
            'status' => 'active',
            'requires_chef' => true,
            'requires_date_time' => true,
            'requires_location' => true,
            'requires_guest_count' => true,
            'chef_selection_mode' => 'platform_assigns',
        ]);

        $package->menus()->attach($menu->id, ['is_default' => true]);
        $package->experienceAddons()->attach($addon->id, [
            'price_override' => null,
            'is_available' => true,
        ]);

        return $package->fresh(['experienceAddons', 'menus']);
    }

    private function makeVenueTastingPackage(): Package
    {
        $category = PackageCategory::query()->create([
            'name' => 'Wine Tasting',
            'slug' => 'wine-tasting-test',
            'status' => true,
        ]);

        return Package::query()->create([
            'package_category_id' => $category->id,
            'name' => 'Cellar Tasting',
            'slug' => 'cellar-tasting-test',
            'short_description' => 'At our tasting room',
            'package_type' => 'wine_experience',
            'pricing_type' => 'per_person',
            'base_price' => 650,
            'min_guests' => 2,
            'max_guests' => 12,
            'duration_minutes' => 90,
            'status' => 'active',
            'requires_chef' => false,
            'requires_date_time' => true,
            'requires_location' => false,
            'location_mode' => 'at_venue',
            'requires_guest_count' => true,
            'chef_selection_mode' => 'none',
        ]);
    }
}
