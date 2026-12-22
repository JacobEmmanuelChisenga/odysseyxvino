<?php

namespace Tests\Feature\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Region;
use App\Models\User;
use App\Models\Wine;
use App\Models\WineVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_view_orders_index_and_order_detail(): void
    {
        $admin = User::factory()->staffAdmin()->create(['status' => true]);
        $order = $this->seedOrder();

        $this->actingAs($admin)
            ->get('/admin/orders')
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('wire:poll.10s', false);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('wire:poll.10s', false);

        $this->actingAs($admin)
            ->get('/admin/orders/'.$order->id)
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('MTN MoMo')
            ->assertSee('Kabulonga');
    }

    public function test_staff_can_open_order_edit_page(): void
    {
        $admin = User::factory()->staffAdmin()->create(['status' => true]);
        $order = $this->seedOrder();

        $this->actingAs($admin)
            ->get('/admin/orders/'.$order->id.'/edit')
            ->assertOk()
            ->assertSee('Order fulfilment');
    }

    public function test_dashboard_shows_sales_overview(): void
    {
        $admin = User::factory()->staffAdmin()->create(['status' => true]);
        $this->seedOrder();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Sales overview')
            ->assertSee('Latest orders')
            ->assertSee('View order');
    }

    private function seedOrder(): Order
    {
        $country = Country::query()->create(['name' => 'Zambia', 'code' => 'ZM']);
        $region = Region::query()->create(['country_id' => $country->id, 'name' => 'Lusaka']);
        $brand = Brand::query()->create(['country_id' => $country->id, 'name' => 'Test Brand', 'status' => true]);
        $category = Category::query()->create(['name' => 'Red Wine', 'status' => true]);
        $wine = Wine::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'region_id' => $region->id,
            'name' => 'Admin Cabernet',
            'status' => true,
        ]);
        $variant = WineVariant::query()->create([
            'wine_id' => $wine->id,
            'sku' => 'ADM-001',
            'volume_ml' => 750,
            'cost_price' => 80,
            'selling_price' => 160,
            'stock_quantity' => 10,
            'status' => true,
        ]);

        $customer = User::factory()->create([
            'name' => 'Ada Customer',
            'phone' => '260977111000',
        ]);

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'order_number' => 'WD-TEST-0001',
            'subtotal' => 160,
            'discount' => 0,
            'delivery_fee' => 35,
            'vat_amount' => 25.6,
            'total_amount' => 220.6,
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'delivery_address' => '12 Kabulonga Road, Lusaka',
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'wine_variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price' => 160,
            'subtotal' => 160,
        ]);

        Payment::query()->create([
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'payment_method' => 'mtn_momo',
            'provider' => 'mtn_momo',
            'phone' => $customer->phone,
            'transaction_reference' => 'WD-TEST-PAY-1',
            'external_id' => (string) Str::uuid(),
            'amount' => 220.6,
            'currency' => 'ZMW',
            'status' => 'successful',
            'provider_status' => 'SUCCESSFUL',
            'paid_at' => now(),
            'meta' => ['mock' => true],
        ]);

        return $order->fresh(['user', 'items', 'payments']);
    }
}
