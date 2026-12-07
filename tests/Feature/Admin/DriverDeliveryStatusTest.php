<?php

namespace Tests\Feature\Admin;

use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Services\Operations\DriverDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverDeliveryStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_can_mark_a_delivery_as_delivered(): void
    {
        $customer = User::factory()->create();
        $driverUser = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'driver',
            'email' => 'driver-status@winedelivery.zm',
            'status' => true,
        ]);

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'order_number' => 'WD-TEST-DLV',
            'subtotal' => 50,
            'discount' => 0,
            'delivery_fee' => 35,
            'vat_amount' => 0,
            'total_amount' => 85,
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'delivery_address' => 'Kabulonga',
        ]);

        $delivery = Delivery::query()->create([
            'order_id' => $order->id,
            'delivery_driver_id' => $driverUser->fresh()->deliveryDriver->id,
            'status' => 'assigned',
            'delivery_address' => 'Kabulonga',
        ]);

        $this->actingAs($driverUser);

        $service = app(DriverDeliveryService::class);
        $service->markPickedUp($delivery);
        $service->markOutForDelivery($delivery->fresh());
        $completed = $service->markDelivered($delivery->fresh());

        $this->assertSame('delivered', $completed->status);
        $this->assertNotNull($completed->delivered_at);
        $this->assertSame('delivered', $completed->order->order_status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'delivery.status_updated',
            'auditable_id' => $delivery->id,
        ]);
    }
}
