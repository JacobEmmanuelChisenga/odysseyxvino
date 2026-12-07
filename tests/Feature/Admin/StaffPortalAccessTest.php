<?php

namespace Tests\Feature\Admin;

use App\Filament\Chef\Resources\Bookings\MyBookingResource;
use App\Filament\Driver\Resources\Deliveries\MyDeliveryResource;
use App\Filament\Resources\Deliveries\DeliveryResource;
use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Wines\WineResource;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\StaffAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffPortalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_uses_driver_portal_not_admin(): void
    {
        $driverUser = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'driver',
            'email' => 'raymond@gmail.com',
            'status' => true,
        ]);

        $this->actingAs($driverUser)
            ->get('/admin')
            ->assertForbidden();

        $this->actingAs($driverUser)
            ->get('/driver')
            ->assertOk()
            ->assertSee('Home')
            ->assertSee("Today's deliveries")
            ->assertSee('Active jobs')
            ->assertSee('Completed')
            ->assertSee('All jobs')
            ->assertSee('Profile');

        $this->actingAs($driverUser)->get('/driver/today')->assertOk();
        $this->actingAs($driverUser)->get('/driver/active')->assertOk();
        $this->actingAs($driverUser)->get('/driver/completed')->assertOk();
        $this->actingAs($driverUser)->get('/driver/account')->assertOk();
        $this->actingAs($driverUser)->get('/driver/app-settings')->assertForbidden();

        $this->assertSame('/driver', StaffAccess::homePath($driverUser));
        $this->assertTrue(MyDeliveryResource::canAccess());
        $this->assertFalse(WineResource::canAccess());
        $this->assertFalse(OrderResource::canAccess());
        $this->assertFalse(UserResource::canAccess());
        $this->assertTrue(AdminAccess::isDriver());
        $this->assertNotNull($driverUser->fresh()->deliveryDriver);
    }

    public function test_legacy_delivery_role_opens_driver_portal(): void
    {
        $driverUser = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'delivery',
            'email' => 'legacy-driver@winedelivery.zm',
            'status' => true,
        ]);

        $this->actingAs($driverUser)
            ->get('/driver')
            ->assertOk();

        $this->actingAs($driverUser)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_driver_only_sees_assigned_deliveries(): void
    {
        $customer = User::factory()->create();
        $driverUser = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'driver',
            'email' => 'driver@winedelivery.zm',
            'status' => true,
        ]);
        $otherUser = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'driver',
            'email' => 'other-driver@winedelivery.zm',
            'status' => true,
        ]);
        $otherDriver = $otherUser->fresh()->deliveryDriver;

        $orderA = Order::query()->create([
            'user_id' => $customer->id,
            'order_number' => 'WD-TEST-DRV-A',
            'subtotal' => 50,
            'discount' => 0,
            'delivery_fee' => 35,
            'vat_amount' => 0,
            'total_amount' => 85,
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'delivery_address' => 'Kabulonga',
        ]);

        $orderB = Order::query()->create([
            'user_id' => $customer->id,
            'order_number' => 'WD-TEST-DRV-B',
            'subtotal' => 50,
            'discount' => 0,
            'delivery_fee' => 35,
            'vat_amount' => 0,
            'total_amount' => 85,
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'delivery_address' => 'Roma',
        ]);

        $mine = Delivery::query()->create([
            'order_id' => $orderA->id,
            'delivery_driver_id' => $driverUser->fresh()->deliveryDriver->id,
            'status' => 'assigned',
            'delivery_address' => 'Kabulonga',
        ]);

        Delivery::query()->create([
            'order_id' => $orderB->id,
            'delivery_driver_id' => $otherDriver->id,
            'status' => 'assigned',
            'delivery_address' => 'Roma',
        ]);

        $this->actingAs($driverUser);

        $ids = MyDeliveryResource::getEloquentQuery()->pluck('id')->all();

        $this->assertSame([$mine->id], $ids);
    }

    public function test_chef_uses_chef_portal_not_admin(): void
    {
        $chefUser = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'chef',
            'email' => 'chef@winedelivery.zm',
            'status' => true,
        ]);

        $this->actingAs($chefUser)
            ->get('/admin')
            ->assertForbidden();

        $this->actingAs($chefUser)
            ->get('/chef')
            ->assertOk();

        $this->assertTrue(MyBookingResource::canAccess());
        $this->assertFalse(WineResource::canAccess());
        $this->assertFalse(OrderResource::canAccess());
        $this->assertNotNull($chefUser->fresh()->chef);

        $this->actingAs($chefUser)
            ->get('/chef/chefs')
            ->assertNotFound();
    }

    public function test_operations_manager_uses_operations_portal(): void
    {
        $ops = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'operations',
            'email' => 'ops@winedelivery.zm',
            'status' => true,
        ]);

        $this->actingAs($ops)
            ->get('/admin')
            ->assertForbidden();

        $this->actingAs($ops)
            ->get('/operations')
            ->assertOk();

        $this->assertTrue(OrderResource::canAccess());
        $this->assertTrue(DeliveryResource::canAccess());
        $this->assertFalse(UserResource::canAccess());
        $this->assertFalse(WineResource::canAccess());
        $this->assertSame('/operations', StaffAccess::homePath($ops));
    }

    public function test_store_staff_uses_store_portal(): void
    {
        $staff = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'store_staff',
            'email' => 'store@winedelivery.zm',
            'status' => true,
        ]);

        $this->actingAs($staff)
            ->get('/store')
            ->assertOk();

        $this->actingAs($staff)
            ->get('/admin')
            ->assertForbidden();

        $this->assertTrue(WineResource::canAccess());
        $this->assertTrue(OrderResource::canAccess());
        $this->assertFalse(ExperienceBookingResource::canAccess());
    }
}
