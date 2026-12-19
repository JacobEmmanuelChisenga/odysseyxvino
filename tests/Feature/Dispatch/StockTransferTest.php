<?php

namespace Tests\Feature\Dispatch;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\Inventory;
use App\Models\Region;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Wine;
use App\Models\WineVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_transfer_reserves_on_approval_and_credits_only_what_arrives(): void
    {
        $variant = $this->variant();
        $lusakaManager = $this->staff('warehouse');
        $ndolaManager = $this->staff('warehouse');
        $operations = $this->staff('operations');
        $lusaka = $this->warehouse('Lusaka Warehouse', 'LSK', $lusakaManager);
        $ndola = $this->warehouse('Ndola Warehouse', 'NDL', $ndolaManager);
        $this->stock($lusaka, $variant, 50);
        $this->stock($ndola, $variant, 5);

        $created = $this->asUser($lusakaManager)
            ->postJson('/api/v1/stock-transfers', [
                'from_warehouse_id' => $lusaka->id,
                'to_warehouse_id' => $ndola->id,
                'items' => [['wine_variant_id' => $variant->id, 'quantity' => 20]],
            ])->assertCreated()
            ->assertJsonPath('transfer.status', 'draft');

        $id = $created->json('transfer.id');
        $itemId = $created->json('transfer.items.0.id');

        $this->asUser($lusakaManager)
            ->postJson("/api/v1/stock-transfers/{$id}/submit")
            ->assertOk()
            ->assertJsonPath('transfer.status', 'requested');

        $this->asUser($lusakaManager)
            ->postJson("/api/v1/stock-transfers/{$id}/approve")
            ->assertForbidden();

        $this->asUser($operations)
            ->postJson("/api/v1/stock-transfers/{$id}/approve")
            ->assertOk()
            ->assertJsonPath('transfer.status', 'approved')
            ->assertJsonPath('transfer.approved_by.id', $operations->id);

        $this->assertSame(50, $this->onHand($lusaka, $variant));
        $this->assertSame(20, $this->reserved($lusaka, $variant));

        $this->asUser($operations)
            ->postJson("/api/v1/stock-transfers/{$id}/dispatch")
            ->assertStatus(422);

        $this->asUser($ndolaManager)
            ->postJson("/api/v1/stock-transfers/{$id}/dispatch")
            ->assertStatus(422);

        $this->asUser($lusakaManager)
            ->postJson("/api/v1/stock-transfers/{$id}/dispatch")
            ->assertOk()
            ->assertJsonPath('transfer.status', 'dispatched')
            ->assertJsonPath('transfer.items.0.quantity_in_transit', 20)
            ->assertJsonPath('transfer.dispatched_by.id', $lusakaManager->id);

        $this->assertSame(30, $this->onHand($lusaka, $variant));
        $this->assertSame(0, $this->reserved($lusaka, $variant));
        $this->assertSame(5, $this->onHand($ndola, $variant));

        $this->asUser($lusakaManager)
            ->postJson("/api/v1/stock-transfers/{$id}/receive", [
                'items' => [['id' => $itemId, 'quantity_received' => 18, 'discrepancy_reason' => 'missing']],
            ])->assertStatus(422);

        $this->asUser($ndolaManager)
            ->postJson("/api/v1/stock-transfers/{$id}/receive", [
                'items' => [['id' => $itemId, 'quantity_received' => 18]],
            ])->assertStatus(422);

        $this->assertSame(5, $this->onHand($ndola, $variant));

        $this->asUser($ndolaManager)
            ->postJson("/api/v1/stock-transfers/{$id}/receive", [
                'items' => [['id' => $itemId, 'quantity_received' => 18, 'discrepancy_reason' => 'missing']],
            ])->assertOk()
            ->assertJsonPath('transfer.status', 'received')
            ->assertJsonPath('transfer.has_discrepancy', true)
            ->assertJsonPath('transfer.items.0.quantity_received', 18)
            ->assertJsonPath('transfer.items.0.discrepancy_quantity', 2)
            ->assertJsonPath('transfer.items.0.quantity_in_transit', 0)
            ->assertJsonPath('transfer.received_by.id', $ndolaManager->id);

        $this->assertSame(23, $this->onHand($ndola, $variant));
        $this->assertSame(30, $this->onHand($lusaka, $variant));
        $this->assertTrue(
            StockTransfer::query()->find($id)->events()->where('action', 'discrepancy')->exists()
        );
        $this->assertSame(18, (int) StockMovement::query()
            ->where('reference_id', $id)
            ->where('notes', 'receive')
            ->value('quantity'));
        $this->assertSame(20, (int) StockMovement::query()
            ->where('reference_id', $id)
            ->where('notes', 'dispatch')
            ->value('quantity'));
    }

    public function test_stock_rules_block_invalid_transfers(): void
    {
        $variant = $this->variant();
        $manager = $this->staff('warehouse');
        $other = $this->staff('warehouse');
        $kitwe = $this->staff('warehouse');
        $lusaka = $this->warehouse('Lusaka Warehouse', 'LSK', $manager);
        $ndola = $this->warehouse('Ndola Warehouse', 'NDL', $other);
        $kitweWarehouse = $this->warehouse('Kitwe Warehouse', 'KTW', $kitwe);
        $this->stock($lusaka, $variant, 4);

        $this->asUser($manager)->postJson('/api/v1/stock-transfers', [
            'from_warehouse_id' => $lusaka->id,
            'to_warehouse_id' => $lusaka->id,
            'items' => [['wine_variant_id' => $variant->id, 'quantity' => 1]],
        ])->assertStatus(422);

        $this->asUser($manager)->postJson('/api/v1/stock-transfers', [
            'from_warehouse_id' => $lusaka->id,
            'to_warehouse_id' => $ndola->id,
            'items' => [['wine_variant_id' => $variant->id, 'quantity' => 5]],
        ])->assertStatus(422);

        $this->asUser($other)
            ->postJson('/api/v1/stock-transfers', [
                'from_warehouse_id' => $lusaka->id,
                'to_warehouse_id' => $ndola->id,
                'items' => [['wine_variant_id' => $variant->id, 'quantity' => 1]],
            ])->assertForbidden();

        $created = $this->asUser($manager)->postJson('/api/v1/stock-transfers', [
            'from_warehouse_id' => $lusaka->id,
            'to_warehouse_id' => $ndola->id,
            'items' => [['wine_variant_id' => $variant->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->asUser($kitwe)
            ->getJson('/api/v1/stock-transfers/'.$created->json('transfer.id'))
            ->assertNotFound();

        $this->asUser(User::factory()->create())
            ->getJson('/api/v1/stock-transfers')
            ->assertForbidden();

        $this->assertSame(0, $kitweWarehouse->inventories()->count());
    }

    public function test_cancelling_an_approved_transfer_releases_the_reservation(): void
    {
        $variant = $this->variant();
        $manager = $this->staff('warehouse');
        $operations = $this->staff('operations');
        $from = $this->warehouse('Lusaka Warehouse', 'LSK', $manager);
        $to = $this->warehouse('Ndola Warehouse', 'NDL');
        $this->stock($from, $variant, 10);

        $id = $this->asUser($manager)
            ->postJson('/api/v1/stock-transfers', [
                'from_warehouse_id' => $from->id,
                'to_warehouse_id' => $to->id,
                'items' => [['wine_variant_id' => $variant->id, 'quantity' => 6]],
            ])->json('transfer.id');

        $this->asUser($manager)->postJson("/api/v1/stock-transfers/{$id}/submit")->assertOk();
        $this->asUser($operations)
            ->postJson("/api/v1/stock-transfers/{$id}/approve")
            ->assertOk();

        $this->assertSame(6, $this->reserved($from, $variant));

        $this->asUser($manager)->postJson("/api/v1/stock-transfers/{$id}/cancel")
            ->assertOk()
            ->assertJsonPath('transfer.status', 'cancelled');

        $this->assertSame(0, $this->reserved($from, $variant));
        $this->assertSame(10, $this->onHand($from, $variant));

        $this->asUser($manager)->postJson("/api/v1/stock-transfers/{$id}/dispatch")
            ->assertStatus(422);
    }

    public function test_transfer_screens_are_scoped_to_the_branch(): void
    {
        $variant = $this->variant();
        $manager = $this->staff('warehouse');
        $other = $this->staff('warehouse');
        $admin = User::factory()->staffAdmin()->create(['status' => true]);
        $from = $this->warehouse('Lusaka Warehouse', 'LSK', $manager);
        $to = $this->warehouse('Ndola Warehouse', 'NDL', $other);
        $this->stock($from, $variant, 3);

        $number = $this->asUser($manager)
            ->postJson('/api/v1/stock-transfers', [
                'from_warehouse_id' => $from->id,
                'to_warehouse_id' => $to->id,
                'items' => [['wine_variant_id' => $variant->id, 'quantity' => 1]],
            ])->json('transfer.transfer_number');

        $this->browseAs($manager)->get('/warehouse/stock-transfers')->assertOk()->assertSee($number);
        $this->browseAs($other)->get('/warehouse/stock-transfers')->assertOk()->assertSee($number);
        $this->browseAs($admin)->get('/admin/stock-transfers')->assertOk()->assertSee($number);
        $this->browseAs($admin)->get('/admin/stock-transfers/'.StockTransfer::query()->where('transfer_number', $number)->value('id'))
            ->assertOk()
            ->assertSee('Sending');
    }

    private function asUser(User $user): static
    {
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('staff')->plainTextToken);
    }

    private function browseAs(User $user): static
    {
        $this->flushHeaders();
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        return $this->actingAs($user, 'web');
    }

    private function staff(string $role): User
    {
        return User::factory()->create([
            'user_type' => 'staff',
            'role' => $role,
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

    private function stock(Warehouse $warehouse, WineVariant $variant, int $quantity): void
    {
        Inventory::query()->updateOrCreate(
            ['warehouse_id' => $warehouse->id, 'wine_variant_id' => $variant->id],
            ['quantity' => $quantity, 'quantity_reserved' => 0],
        );
    }

    private function onHand(Warehouse $warehouse, WineVariant $variant): int
    {
        return (int) Inventory::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('wine_variant_id', $variant->id)
            ->value('quantity');
    }

    private function reserved(Warehouse $warehouse, WineVariant $variant): int
    {
        return (int) Inventory::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('wine_variant_id', $variant->id)
            ->value('quantity_reserved');
    }

    private function variant(): WineVariant
    {
        $country = Country::query()->create(['name' => 'Zambia', 'code' => 'ZM']);
        $region = Region::query()->create(['country_id' => $country->id, 'name' => 'Test']);
        $category = Category::query()->create(['name' => 'Red', 'status' => true]);
        $brand = Brand::query()->create(['name' => 'Test Brand']);
        $wine = Wine::query()->create([
            'name' => 'Transfer Wine',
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
            'sku' => 'TRF-'.uniqid(),
            'volume_ml' => 750,
            'packaging_type' => 'bottle',
            'cost_price' => 40,
            'selling_price' => 90,
            'stock_quantity' => 0,
            'status' => true,
        ]);
    }
}
