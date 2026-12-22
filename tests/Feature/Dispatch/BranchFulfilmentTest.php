<?php

namespace Tests\Feature\Dispatch;

use App\Models\Order;
use App\Models\OrderStatusEvent;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchFulfilmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_manager_only_sees_and_advances_their_warehouse_orders(): void
    {
        $customer = User::factory()->create();
        $ndolaManager = $this->staff('warehouse');
        $lusakaManager = $this->staff('warehouse');
        $ndola = $this->warehouse('Ndola Warehouse', 'NDL', $ndolaManager);
        $lusaka = $this->warehouse('Lusaka Warehouse', 'LSK', $lusakaManager);

        $own = $this->order($customer, $ndola, 'OXV-00125', 'paid', 'pending');
        $other = $this->order($customer, $lusaka, 'OXV-00126', 'paid', 'pending');

        $token = $ndolaManager->createToken('staff')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/branch/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_number', 'OXV-00125');

        $this->withToken($token)->getJson('/api/v1/branch/orders/'.$other->id)
            ->assertNotFound();

        $this->withToken($token)->postJson('/api/v1/branch/orders/'.$other->id.'/confirm')
            ->assertNotFound();

        $this->withToken($token)->postJson('/api/v1/branch/orders/'.$own->id.'/confirm')
            ->assertOk()
            ->assertJsonPath('order.order_status', 'confirmed');

        $this->withToken($token)->postJson('/api/v1/branch/orders/'.$own->id.'/process')->assertOk();
        $this->withToken($token)->postJson('/api/v1/branch/orders/'.$own->id.'/pack')->assertOk();
        $this->withToken($token)->postJson('/api/v1/branch/orders/'.$own->id.'/dispatch')
            ->assertOk()
            ->assertJsonPath('order.order_status', 'dispatched')
            ->assertJsonPath('order.status_events.0.to_status', 'dispatched')
            ->assertJsonPath('order.status_events.0.user.id', $ndolaManager->id);

        $this->assertSame('dispatched', $own->fresh()->order_status);
        $this->assertSame('pending', $other->fresh()->order_status);
        $this->assertSame(4, OrderStatusEvent::query()->where('order_id', $own->id)->count());
    }

    public function test_warehouse_staff_follow_their_assigned_branch_not_another_order_id(): void
    {
        $customer = User::factory()->create();
        $ndola = $this->warehouse('Ndola Warehouse', 'NDL');
        $lusaka = $this->warehouse('Lusaka Warehouse', 'LSK');
        $staff = $this->staff('warehouse', $ndola->id);
        $own = $this->order($customer, $ndola, 'OXV-00200', 'paid', 'confirmed');
        $other = $this->order($customer, $lusaka, 'OXV-00201', 'paid', 'confirmed');

        $token = $staff->createToken('staff')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/branch/orders/'.$other->id.'/process')
            ->assertNotFound();

        $this->withToken($token)->postJson('/api/v1/branch/orders/'.$own->id.'/process')
            ->assertOk()
            ->assertJsonPath('order.order_status', 'processing');
    }

    public function test_unpaid_and_skipped_transitions_are_rejected(): void
    {
        $customer = User::factory()->create();
        $manager = $this->staff('warehouse');
        $warehouse = $this->warehouse('Ndola Warehouse', 'NDL', $manager);
        $unpaid = $this->order($customer, $warehouse, 'OXV-00300', 'pending', 'pending');
        $paid = $this->order($customer, $warehouse, 'OXV-00301', 'paid', 'pending');
        $token = $manager->createToken('staff')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/branch/orders/'.$unpaid->id.'/confirm')
            ->assertStatus(422);

        $this->withToken($token)->postJson('/api/v1/branch/orders/'.$paid->id.'/pack')
            ->assertStatus(422);

        $this->assertSame('pending', $paid->fresh()->order_status);
    }

    public function test_customers_and_drivers_cannot_use_branch_orders(): void
    {
        $customer = User::factory()->create();
        $driver = $this->staff('driver');
        $warehouse = $this->warehouse('Ndola Warehouse', 'NDL');
        $order = $this->order($customer, $warehouse, 'OXV-00400', 'paid', 'pending');

        $this->withToken($customer->createToken('mobile')->plainTextToken)
            ->getJson('/api/v1/branch/orders')
            ->assertForbidden();

        $this->withToken($driver->createToken('staff')->plainTextToken)
            ->postJson('/api/v1/branch/orders/'.$order->id.'/confirm')
            ->assertForbidden();
    }

    public function test_branch_order_screens_poll_for_new_orders(): void
    {
        $manager = $this->staff('warehouse');
        $warehouse = $this->warehouse('Ndola Warehouse', 'NDL', $manager);
        $manager->forceFill(['warehouse_id' => $warehouse->id])->save();

        $this->actingAs($manager)
            ->get('/warehouse')
            ->assertOk()
            ->assertSee('wire:poll.10s', false);

        $this->actingAs($manager)
            ->get('/warehouse/branch-orders')
            ->assertOk()
            ->assertSee('wire:poll.10s', false);
    }

    public function test_operations_can_fulfil_any_branch(): void
    {
        $customer = User::factory()->create();
        $operations = $this->staff('operations');
        $ndola = $this->warehouse('Ndola Warehouse', 'NDL');
        $lusaka = $this->warehouse('Lusaka Warehouse', 'LSK');
        $first = $this->order($customer, $ndola, 'OXV-00500', 'paid', 'pending');
        $second = $this->order($customer, $lusaka, 'OXV-00501', 'paid', 'pending');

        $token = $operations->createToken('staff')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/branch/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->withToken($token)->postJson('/api/v1/branch/orders/'.$first->id.'/confirm')->assertOk();
        $this->withToken($token)->postJson('/api/v1/branch/orders/'.$second->id.'/confirm')->assertOk();
    }

    private function staff(string $role, ?int $warehouseId = null): User
    {
        return User::factory()->create([
            'user_type' => 'staff',
            'role' => $role,
            'warehouse_id' => $warehouseId,
            'status' => true,
        ]);
    }

    private function warehouse(string $name, string $code, ?User $manager = null): Warehouse
    {
        return Warehouse::query()->create([
            'name' => $name,
            'code' => $code,
            'status' => true,
            'manager_id' => $manager?->id,
        ]);
    }

    private function order(User $customer, Warehouse $warehouse, string $number, string $payment, string $status): Order
    {
        return Order::query()->create([
            'user_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_number' => $number,
            'subtotal' => 450,
            'discount' => 0,
            'delivery_fee' => 55,
            'vat_amount' => 0,
            'total_amount' => 505,
            'payment_status' => $payment,
            'order_status' => $status,
            'delivery_address' => $warehouse->name,
        ]);
    }
}
