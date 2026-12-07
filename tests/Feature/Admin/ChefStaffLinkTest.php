<?php

namespace Tests\Feature\Admin;

use App\Filament\Chef\Resources\Bookings\MyBookingResource;
use App\Models\Chef;
use App\Models\ExperienceBooking;
use App\Models\Package;
use App\Models\User;
use App\Services\Staff\ChefAccountLinker;
use Database\Seeders\ChefStaffSeeder;
use Database\Seeders\PackageSeeder;
use Database\Seeders\StaffUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChefStaffLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_chefs_link_to_staff_portal_users(): void
    {
        $this->seed([StaffUsersSeeder::class, PackageSeeder::class, ChefStaffSeeder::class]);

        $chefUser = User::query()->where('email', 'chef@winedelivery.zm')->firstOrFail();

        $james = Chef::query()->where('name', 'Chef James Banda')->firstOrFail();

        $this->assertSame($chefUser->id, $james->user_id);
        $this->assertSame('chef', $chefUser->role);
        $this->assertNotNull($chefUser->chef);

        $this->actingAs($chefUser)
            ->get('/chef')
            ->assertOk();
    }

    public function test_linked_chef_sees_assigned_booking_in_portal(): void
    {
        $this->seed([StaffUsersSeeder::class, PackageSeeder::class, ChefStaffSeeder::class]);

        $chef = Chef::query()->where('name', 'Chef James Banda')->firstOrFail();
        $chefUser = $chef->user;
        $this->assertNotNull($chefUser);

        $package = Package::query()->where('requires_chef', true)->firstOrFail();
        $customer = User::factory()->create(['user_type' => 'customer']);

        ExperienceBooking::query()->create([
            'booking_number' => 'EXP-CHEF-PORTAL-1',
            'user_id' => $customer->id,
            'package_id' => $package->id,
            'chef_id' => $chef->id,
            'guests' => 4,
            'booking_date' => now()->addDays(3)->toDateString(),
            'start_time' => '18:00:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'assignment_status' => 'assigned',
            'subtotal' => 500,
            'addons_total' => 0,
            'total' => 500,
            'pricing_type_snapshot' => $package->pricing_type,
            'base_price_snapshot' => $package->base_price,
            'price_per_person_snapshot' => $package->price_per_person,
            'package_name_snapshot' => $package->name,
        ]);

        $this->actingAs($chefUser);

        $numbers = MyBookingResource::getEloquentQuery()->pluck('booking_number')->all();

        $this->assertContains('EXP-CHEF-PORTAL-1', $numbers);
    }

    public function test_linker_sets_chef_role_when_staff_user_linked(): void
    {
        $staff = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'store_staff',
            'email' => 'cook@winedelivery.zm',
            'status' => true,
        ]);

        $chef = Chef::query()->create([
            'name' => 'Chef Link Test',
            'status' => 'available',
            'user_id' => $staff->id,
        ]);

        app(ChefAccountLinker::class)->syncStaffAccount($chef);

        $this->assertSame('chef', $staff->fresh()->role);
        $this->assertTrue($staff->fresh()->chef->is($chef));
    }
}