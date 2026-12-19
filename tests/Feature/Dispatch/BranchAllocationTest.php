<?php

namespace Tests\Feature\Dispatch;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\DeliveryTimeSlot;
use App\Models\DeliveryZone;
use App\Models\Inventory;
use App\Models\Region;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Wine;
use App\Models\WineVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchAllocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_nearest_in_stock_branch_is_chosen(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $variant = $this->makeVariant(10, 100);

        $lusaka = $this->branch('LSK', 'Lusaka', -15.387526, 28.322816);
        $ndola = $this->branch('NDL', 'Ndola', -12.970000, 28.640000);
        $this->ring($lusaka, 'Lusaka inner', 0, 15, 40);
        $this->ring($ndola, 'Ndola inner', 0, 15, 55);
        $this->stock($lusaka, $variant, 10);
        $this->stock($ndola, $variant, 10);

        $addressId = $this->address($token, -15.400000, 28.330000);
        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'wine_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertCreated();

        $this->withToken($token)->postJson('/api/v1/delivery/estimate', [
            'latitude' => -15.400000,
            'longitude' => 28.330000,
        ])->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('branch.code', 'LSK')
            ->assertJsonPath('delivery.fee', 40);

        $slot = $this->slot();
        $this->withToken($token)->postJson('/api/v1/checkout', [
            'address_id' => $addressId,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time_slot_id' => $slot->id,
        ])->assertCreated()
            ->assertJsonPath('order.warehouse.code', 'LSK')
            ->assertJsonPath('order.delivery_fee', 40);
    }

    public function test_closer_branch_is_skipped_when_it_cannot_fulfil_the_cart(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $variant = $this->makeVariant(0, 100);

        $lusaka = $this->branch('LSK', 'Lusaka', -15.387526, 28.322816);
        $ndola = $this->branch('NDL', 'Ndola', -12.970000, 28.640000);
        $this->ring($lusaka, 'Lusaka wide', 0, 500, 40);
        $this->ring($ndola, 'Ndola wide', 0, 500, 70);
        $this->stock($lusaka, $variant, 0);
        $this->stock($ndola, $variant, 4);

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'wine_variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertCreated();

        $this->withToken($token)->postJson('/api/v1/delivery/estimate', [
            'latitude' => -15.400000,
            'longitude' => 28.330000,
        ])->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('branch.code', 'NDL')
            ->assertJsonPath('delivery.fee', 70);
    }

    public function test_checkout_fails_when_no_branch_can_fulfil_the_cart(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $variant = $this->makeVariant(0, 80);
        $lusaka = $this->branch('LSK', 'Lusaka', -15.387526, 28.322816);
        $this->ring($lusaka, 'Lusaka inner', 0, 20, 35);
        $this->stock($lusaka, $variant, 1);

        $addressId = $this->address($token, -15.400000, 28.330000);
        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'wine_variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertStatus(422);

        $this->withToken($token)->postJson('/api/v1/checkout', [
            'address_id' => $addressId,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time_slot_id' => $this->slot()->id,
        ])->assertStatus(422);
    }

    public function test_second_checkout_cannot_take_the_last_reserved_bottle(): void
    {
        $variant = $this->makeVariant(1, 90);
        $lusaka = $this->branch('LSK', 'Lusaka', -15.387526, 28.322816);
        $zone = $this->ring($lusaka, 'Lusaka inner', 0, 20, 30);
        $this->stock($lusaka, $variant, 1);
        $slot = $this->slot();

        $first = User::factory()->create();
        $firstToken = $first->createToken('mobile')->plainTextToken;
        $firstAddress = $this->address($firstToken, -15.400000, 28.330000);
        $this->withToken($firstToken)->postJson('/api/v1/cart/items', [
            'wine_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertCreated();
        $this->withToken($firstToken)->postJson('/api/v1/checkout', [
            'address_id' => $firstAddress,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time_slot_id' => $slot->id,
        ])->assertCreated();

        $second = User::factory()->create();
        $secondToken = $second->createToken('mobile')->plainTextToken;
        $secondAddress = $this->address($secondToken, -15.401000, 28.331000);
        $this->withToken($secondToken)->postJson('/api/v1/cart/items', [
            'wine_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertStatus(422);

        $this->assertSame(30.0, (float) $zone->fresh()->delivery_fee);
    }

    public function test_equal_distance_uses_warehouse_code_as_the_tie_break(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $variant = $this->makeVariant(10, 100);

        $later = $this->branch('ZZZ', 'Later', -15.400000, 28.330000);
        $earlier = $this->branch('AAA', 'Earlier', -15.400000, 28.330000);
        $this->ring($later, 'Later ring', 0, 10, 70);
        $this->ring($earlier, 'Earlier ring', 0, 10, 40);
        $this->stock($later, $variant, 5);
        $this->stock($earlier, $variant, 5);

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'wine_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertCreated();

        $this->withToken($token)->postJson('/api/v1/delivery/estimate', [
            'latitude' => -15.400000,
            'longitude' => 28.330000,
        ])->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('branch.code', 'AAA');
    }

    public function test_changing_one_branch_fee_does_not_change_the_other(): void
    {
        $lusaka = $this->branch('LSK', 'Lusaka', -15.387526, 28.322816);
        $ndola = $this->branch('NDL', 'Ndola', -12.970000, 28.640000);
        $lusakaZone = $this->ring($lusaka, 'Lusaka inner', 0, 10, 40);
        $ndolaZone = $this->ring($ndola, 'Ndola inner', 0, 10, 55);

        $lusakaZone->update(['delivery_fee' => 48]);

        $this->assertSame(48.0, (float) $lusakaZone->fresh()->delivery_fee);
        $this->assertSame(55.0, (float) $ndolaZone->fresh()->delivery_fee);
    }

    private function branch(string $code, string $city, float $lat, float $lng): Warehouse
    {
        return Warehouse::query()->create([
            'name' => 'Odyssey X Vino – '.$city,
            'code' => $code,
            'city' => $city,
            'latitude' => $lat,
            'longitude' => $lng,
            'delivers' => true,
            'status' => true,
        ]);
    }

    private function ring(Warehouse $warehouse, string $name, float $min, float $max, float $fee): DeliveryZone
    {
        return DeliveryZone::query()->create([
            'warehouse_id' => $warehouse->id,
            'name' => $name,
            'delivery_fee' => $fee,
            'min_radius_km' => $min,
            'max_radius_km' => $max,
            'status' => true,
        ]);
    }

    private function stock(Warehouse $warehouse, WineVariant $variant, int $quantity): void
    {
        Inventory::query()->updateOrCreate(
            ['warehouse_id' => $warehouse->id, 'wine_variant_id' => $variant->id],
            ['quantity' => $quantity, 'quantity_reserved' => 0],
        );
    }

    private function address(string $token, float $lat, float $lng): int
    {
        return $this->withToken($token)->postJson('/api/v1/addresses', [
            'label' => 'Home',
            'province' => 'Lusaka',
            'city' => 'Lusaka',
            'area' => 'Roma',
            'address_line' => 'Plot 1',
            'latitude' => $lat,
            'longitude' => $lng,
        ])->assertCreated()->json('address.id');
    }

    private function slot(): DeliveryTimeSlot
    {
        return DeliveryTimeSlot::query()->firstOrCreate(
            ['label' => '14:00 – 16:00'],
            [
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'sort_order' => 1,
                'status' => true,
            ],
        );
    }

    private function makeVariant(int $stock, float $price): WineVariant
    {
        $country = Country::query()->create(['name' => 'Zambia', 'code' => 'ZM']);
        $region = Region::query()->create(['country_id' => $country->id, 'name' => 'Test']);
        $category = Category::query()->create(['name' => 'Red', 'status' => true]);
        $brand = Brand::query()->create(['name' => 'Test Brand']);
        $wine = Wine::query()->create([
            'name' => 'Dispatch Wine',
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
            'sku' => 'DSP-'.uniqid(),
            'volume_ml' => 750,
            'packaging_type' => 'bottle',
            'cost_price' => 40,
            'selling_price' => $price,
            'stock_quantity' => $stock,
            'status' => true,
        ]);
    }
}
