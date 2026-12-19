<?php

namespace Tests\Feature\Customers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ChatRoom;
use App\Models\Country;
use App\Models\DeliveryZone;
use App\Models\Promotion;
use App\Models\Region;
use App\Models\User;
use App\Models\Wine;
use App\Models\WineVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDispatchStock;
use Tests\TestCase;

class CustomerApiFlowTest extends TestCase
{
    use RefreshDatabase;
    use SeedsDispatchStock;

    public function test_customer_can_complete_commerce_and_engagement_flow(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $auth = fn () => $this->withToken($token);

        $variant = $this->makeVariant(stock: 10, price: 150);
        $zone = DeliveryZone::query()->create([
            'name' => 'Lusaka Central',
            'delivery_fee' => 35,
            'areas' => ['Roma', 'Kabulonga'],
            'status' => true,
        ]);
        $this->seedDispatchStock($variant, $zone, 10);
        $slot = \App\Models\DeliveryTimeSlot::query()->create([
            'label' => '14:00 – 16:00',
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'sort_order' => 1,
            'status' => true,
        ]);
        $promotion = Promotion::query()->create([
            'name' => 'Weekend 10%',
            'type' => 'percentage',
            'value' => 10,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'status' => true,
        ]);
        $room = ChatRoom::query()->create([
            'name' => 'Wine Lovers',
            'slug' => 'wine-lovers',
            'description' => 'General chat',
            'is_active' => true,
        ]);

        $auth()->patchJson('/api/v1/profile', [
            'name' => 'Chanda Customer',
            'chat_nickname' => 'WineFan',
            'marketing_consent' => true,
            'date_of_birth' => now()->subYears(25)->toDateString(),
        ])->assertOk()
            ->assertJsonPath('user.name', 'Chanda Customer')
            ->assertJsonPath('user.profile.chat_nickname', 'WineFan');

        $addressId = $auth()->postJson('/api/v1/addresses', [
            'label' => 'Home',
            'province' => 'Lusaka',
            'city' => 'Lusaka',
            'area' => 'Roma',
            'address_line' => '12 Twikatane Road',
            'is_default' => true,
            ...$this->lusakaPin(),
        ])->assertCreated()
            ->json('address.id');

        $auth()->postJson('/api/v1/cart/items', [
            'wine_variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertCreated()
            ->assertJsonPath('cart.item_count', 2)
            ->assertJsonPath('cart.subtotal', 300);

        $this->getJson('/api/v1/promotions')
            ->assertOk()
            ->assertJsonPath('data.0.id', $promotion->id);

        $this->getJson('/api/v1/delivery-zones')
            ->assertOk()
            ->assertJsonPath('data.0.id', $zone->id);

        $order = $auth()->postJson('/api/v1/checkout', [
            'address_id' => $addressId,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time_slot_id' => $slot->id,
            'promotion_id' => $promotion->id,
            'delivery_notes' => 'Call on arrival',
        ])->assertCreated()
            ->json('order');

        $this->assertSame(300.0, (float) $order['subtotal']);
        $this->assertSame(30.0, (float) $order['discount']);
        $this->assertSame(35.0, (float) $order['delivery_fee']);
        $this->assertSame(305.0, (float) $order['total_amount']);
        $this->assertSame('pending', $order['payment_status']);

        $this->assertDatabaseHas('wine_variants', [
            'id' => $variant->id,
            'stock_quantity' => 8,
        ]);

        $auth()->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.item_count', 0);

        $auth()->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonPath('data.0.id', $order['id']);

        $auth()->getJson('/api/v1/orders/'.$order['id'])
            ->assertOk()
            ->assertJsonPath('data.order_number', $order['order_number']);

        $auth()->getJson('/api/v1/orders/'.$order['id'].'/delivery')
            ->assertOk()
            ->assertJsonPath('delivery.status', 'pending')
            ->assertJsonPath('delivery.delivery_notes', 'Call on arrival');

        $auth()->putJson('/api/v1/wines/'.$variant->wine_id.'/reviews', [
            'rating' => 5,
            'comment' => 'Fantastic bottle',
        ])->assertOk()
            ->assertJsonPath('review.rating', 5);

        $this->getJson('/api/v1/wines/'.$variant->wine_id.'/reviews')
            ->assertOk()
            ->assertJsonPath('data.0.rating', 5);

        $auth()->postJson('/api/v1/chat/rooms/'.$room->id.'/messages', [
            'body' => 'Anyone tried this cabernet?',
        ])->assertCreated()
            ->assertJsonPath('data.body', 'Anyone tried this cabernet?');

        $this->getJson('/api/v1/chat/rooms/'.$room->id.'/messages')
            ->assertOk()
            ->assertJsonPath('data.0.body', 'Anyone tried this cabernet?');

        $auth()->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $notificationId = $auth()->getJson('/api/v1/notifications')->json('data.0.id');

        $auth()->postJson('/api/v1/notifications/'.$notificationId.'/read')
            ->assertOk();

        $this->assertNotNull(
            $user->fresh()->notifications()->whereKey($notificationId)->first()?->read_at
        );
    }

    public function test_cart_and_checkout_require_authentication(): void
    {
        $this->getJson('/api/v1/cart')->assertUnauthorized();
        $this->postJson('/api/v1/checkout', [])->assertUnauthorized();
        $this->getJson('/api/v1/orders')->assertUnauthorized();
    }

    private function makeVariant(int $stock, float $price): WineVariant
    {
        $country = Country::query()->create(['name' => 'South Africa', 'code' => 'ZA']);
        $region = Region::query()->create(['country_id' => $country->id, 'name' => 'Stellenbosch']);
        $brand = Brand::query()->create(['country_id' => $country->id, 'name' => 'Test Brand', 'status' => true]);
        $category = Category::query()->create(['name' => 'Red', 'status' => true]);

        $wine = Wine::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'region_id' => $region->id,
            'name' => 'Checkout Cabernet',
            'description' => 'Test wine',
            'alcohol_percentage' => 13.5,
            'body' => 'medium',
            'sweetness' => 'dry',
            'status' => true,
            'is_featured' => false,
        ]);

        return WineVariant::query()->create([
            'wine_id' => $wine->id,
            'sku' => 'SKU-CHK-001',
            'volume_ml' => 750,
            'packaging_type' => 'bottle',
            'cost_price' => 80,
            'selling_price' => $price,
            'status' => true,
            'stock_quantity' => $stock,
        ]);
    }
}
