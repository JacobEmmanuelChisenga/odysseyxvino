<?php

namespace Tests\Feature\Customers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\DeliveryTimeSlot;
use App\Models\DeliveryZone;
use App\Models\DevicePushToken;
use App\Models\Region;
use App\Models\User;
use App\Models\Wine;
use App\Models\WineVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsDispatchStock;
use Tests\TestCase;

class CustomerOrderPushTest extends TestCase
{
    use RefreshDatabase;
    use SeedsDispatchStock;

    public function test_checkout_and_payment_send_push_notifications_to_the_customer_phone(): void
    {
        Http::fake([
            'https://exp.host/--/api/v2/push/send' => Http::response([
                'data' => [
                    ['status' => 'ok', 'id' => 'ticket-1'],
                ],
            ], 200),
        ]);

        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $expoToken = 'ExponentPushToken[test-customer-order]';

        DevicePushToken::query()->create([
            'user_id' => $user->id,
            'expo_push_token' => $expoToken,
            'platform' => 'android',
        ]);

        $variant = $this->makeVariant();
        $zone = DeliveryZone::query()->create([
            'name' => 'Lusaka Central',
            'delivery_fee' => 35,
            'areas' => ['Roma'],
            'status' => true,
        ]);
        $this->seedDispatchStock($variant, $zone, 10);
        $slot = DeliveryTimeSlot::query()->create([
            'label' => '14:00 – 16:00',
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'sort_order' => 1,
            'status' => true,
        ]);

        $addressId = $this->withToken($token)->postJson('/api/v1/addresses', [
            'label' => 'Home',
            'province' => 'Lusaka',
            'city' => 'Lusaka',
            'area' => 'Roma',
            'address_line' => '12 Twikatane Road',
            'is_default' => true,
            ...$this->lusakaPin(),
        ])->assertCreated()
            ->json('address.id');

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'wine_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertCreated();

        $order = $this->withToken($token)->postJson('/api/v1/checkout', [
            'address_id' => $addressId,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time_slot_id' => $slot->id,
        ])->assertCreated()
            ->json('order');

        $this->assertSame(1, $user->fresh()->notifications()->count());
        $this->assertSame('order_placed', $user->fresh()->notifications()->first()?->data['type'] ?? null);

        Http::assertSent(function ($request) use ($expoToken, $order) {
            $payload = $request->data();
            $message = $payload[0] ?? $payload;

            return $request->url() === 'https://exp.host/--/api/v2/push/send'
                && ($message['to'] ?? null) === $expoToken
                && ($message['sound'] ?? null) === 'default'
                && ($message['priority'] ?? null) === 'high'
                && ($message['channelId'] ?? null) === 'default'
                && ($message['title'] ?? null) === 'Order placed'
                && ($message['data']['order_id'] ?? null) === $order['id'];
        });

        $payment = $this->withToken($token)->postJson('/api/v1/payments/collections/request', [
            'phone' => '0977123456',
            'amount' => $order['total_amount'],
            'payment_method' => 'mtn_momo',
            'order_id' => $order['id'],
        ])->assertCreated()
            ->json('payment');

        $this->withToken($token)
            ->postJson('/api/v1/payments/collections/'.$payment['transaction_reference'].'/mock-resolve', [
                'result' => 'successful',
            ])
            ->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $order['id'],
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
        ]);

        $this->assertTrue(
            $user->fresh()->notifications()->get()->contains(
                fn ($notification) => ($notification->data['type'] ?? null) === 'order_confirmed'
            )
        );

        Http::assertSent(function ($request) use ($expoToken) {
            $payload = $request->data();
            $message = $payload[0] ?? $payload;

            return $request->url() === 'https://exp.host/--/api/v2/push/send'
                && ($message['to'] ?? null) === $expoToken
                && ($message['title'] ?? null) === 'Order confirmed'
                && ($message['sound'] ?? null) === 'default';
        });
    }

    private function makeVariant(): WineVariant
    {
        $country = Country::query()->create(['name' => 'South Africa', 'code' => 'ZA']);
        $region = Region::query()->create(['country_id' => $country->id, 'name' => 'Stellenbosch']);
        $brand = Brand::query()->create(['country_id' => $country->id, 'name' => 'Test Brand', 'status' => true]);
        $category = Category::query()->create(['name' => 'Red', 'status' => true]);

        $wine = Wine::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'region_id' => $region->id,
            'name' => 'Push Cabernet',
            'description' => 'Test wine',
            'alcohol_percentage' => 13.5,
            'body' => 'medium',
            'sweetness' => 'dry',
            'status' => true,
            'is_featured' => false,
        ]);

        return WineVariant::query()->create([
            'wine_id' => $wine->id,
            'sku' => 'SKU-PUSH-001',
            'volume_ml' => 750,
            'packaging_type' => 'bottle',
            'cost_price' => 80,
            'selling_price' => 150,
            'status' => true,
            'stock_quantity' => 10,
        ]);
    }
}
