<?php

namespace Tests\Feature\Customers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\DeliveryTimeSlot;
use App\Models\DeliveryZone;
use App\Models\Region;
use App\Models\User;
use App\Models\Wine;
use App\Models\WineVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDispatchStock;
use Tests\TestCase;

class CustomerOrderCancelTest extends TestCase
{
    use RefreshDatabase;
    use SeedsDispatchStock;

    public function test_customer_can_cancel_unpaid_pending_order_and_restock(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $variant = $this->makeVariant(stock: 10, price: 150);

        $zone = DeliveryZone::query()->create([
            'name' => 'Ndola',
            'delivery_fee' => 55,
            'areas' => ['Ndola'],
            'status' => true,
        ]);
        $this->seedDispatchStock($variant, $zone, $variant->stock_quantity);
        $slot = DeliveryTimeSlot::query()->create([
            'label' => '14:00 – 16:00',
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'sort_order' => 1,
            'status' => true,
        ]);

        $addressId = $this->withToken($token)->postJson('/api/v1/addresses', [
            'label' => 'Home',
            'province' => 'Copperbelt',
            'city' => 'Ndola',
            'area' => 'Ndola',
            'address_line' => 'Plot 1',
            ...$this->lusakaPin(),
            'is_default' => true,
        ])->assertCreated()
            ->json('address.id');

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'wine_variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertCreated();

        $orderId = $this->withToken($token)->postJson('/api/v1/checkout', [
            'address_id' => $addressId,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time_slot_id' => $slot->id,
        ])->assertCreated()
            ->json('order.id');

        $this->assertDatabaseHas('wine_variants', [
            'id' => $variant->id,
            'stock_quantity' => 8,
        ]);

        $this->withToken($token)
            ->postJson("/api/v1/orders/{$orderId}/cancel")
            ->assertOk()
            ->assertJsonPath('order.order_status', 'cancelled');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'order_status' => 'cancelled',
        ]);

        $this->assertDatabaseHas('wine_variants', [
            'id' => $variant->id,
            'stock_quantity' => 10,
        ]);
    }

    public function test_customer_can_cancel_paid_order_before_delivery_starts_and_refund(): void
    {
        config(['lenco.mock_mode' => true]);

        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $variant = $this->makeVariant(stock: 5, price: 100);
        $zone = DeliveryZone::query()->create([
            'name' => 'Ndola',
            'delivery_fee' => 55,
            'areas' => ['Ndola'],
            'status' => true,
        ]);
        $this->seedDispatchStock($variant, $zone, $variant->stock_quantity);
        $slot = DeliveryTimeSlot::query()->create([
            'label' => '14:00 – 16:00',
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'sort_order' => 1,
            'status' => true,
        ]);

        $addressId = $this->withToken($token)->postJson('/api/v1/addresses', [
            'label' => 'Home',
            'province' => 'Copperbelt',
            'city' => 'Ndola',
            'area' => 'Ndola',
            'address_line' => 'Plot 2',
            ...$this->lusakaPin(),
        ])->json('address.id');

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'wine_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $orderId = $this->withToken($token)->postJson('/api/v1/checkout', [
            'address_id' => $addressId,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time_slot_id' => $slot->id,
        ])->json('order.id');

        \App\Models\Payment::query()->create([
            'order_id' => $orderId,
            'user_id' => $user->id,
            'payment_method' => 'mtn_momo',
            'provider' => 'mtn',
            'phone' => '260977000111',
            'transaction_reference' => 'PAY-CUST-CAN-'.uniqid(),
            'amount' => 155,
            'currency' => 'ZMW',
            'status' => 'successful',
            'paid_at' => now(),
        ]);

        \App\Models\Order::query()->whereKey($orderId)->update([
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
        ]);

        $this->withToken($token)
            ->postJson("/api/v1/orders/{$orderId}/cancel")
            ->assertOk()
            ->assertJsonPath('order.order_status', 'cancelled')
            ->assertJsonPath('order.payment_status', 'refunded');

        $this->assertDatabaseHas('wine_variants', [
            'id' => $variant->id,
            'stock_quantity' => 5,
        ]);
    }

    public function test_customer_cannot_cancel_paid_order_when_driver_assigned(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $variant = $this->makeVariant(stock: 5, price: 100);
        $zone = DeliveryZone::query()->create([
            'name' => 'Ndola',
            'delivery_fee' => 55,
            'areas' => ['Ndola'],
            'status' => true,
        ]);
        $this->seedDispatchStock($variant, $zone, $variant->stock_quantity);
        $slot = DeliveryTimeSlot::query()->create([
            'label' => '14:00 – 16:00',
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'sort_order' => 1,
            'status' => true,
        ]);

        $addressId = $this->withToken($token)->postJson('/api/v1/addresses', [
            'label' => 'Home',
            'province' => 'Copperbelt',
            'city' => 'Ndola',
            'area' => 'Ndola',
            'address_line' => 'Plot 2',
            ...$this->lusakaPin(),
        ])->json('address.id');

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'wine_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $orderId = $this->withToken($token)->postJson('/api/v1/checkout', [
            'address_id' => $addressId,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time_slot_id' => $slot->id,
        ])->json('order.id');

        \App\Models\Order::query()->whereKey($orderId)->update([
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
        ]);

        \App\Models\Delivery::query()->create([
            'order_id' => $orderId,
            'status' => 'assigned',
        ]);

        $this->withToken($token)
            ->postJson("/api/v1/orders/{$orderId}/cancel")
            ->assertStatus(422);
    }

    private function makeVariant(int $stock, float $price): WineVariant
    {
        $country = Country::query()->create(['name' => 'Zambia', 'code' => 'ZM']);
        $region = Region::query()->create(['country_id' => $country->id, 'name' => 'Test']);
        $category = Category::query()->create(['name' => 'Red', 'status' => true]);
        $brand = Brand::query()->create(['name' => 'Test Brand']);
        $wine = Wine::query()->create([
            'name' => 'Test Wine',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'region_id' => $region->id,
            'description' => 'Test',
            'alcohol_percentage' => 13,
            'body' => 'medium',
            'sweetness' => 'dry',
            'status' => true,
            'is_featured' => false,
        ]);

        return WineVariant::query()->create([
            'wine_id' => $wine->id,
            'sku' => 'TEST-SKU-'.uniqid(),
            'volume_ml' => 750,
            'packaging_type' => 'bottle',
            'cost_price' => 80,
            'selling_price' => $price,
            'stock_quantity' => $stock,
            'status' => true,
        ]);
    }
}