<?php

namespace Tests\Feature\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\Region;
use App\Models\User;
use App\Models\Wine;
use App\Models\WineVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_modern_widgets_for_staff(): void
    {
        $admin = User::factory()->staffAdmin()->create(['status' => true]);

        $country = Country::query()->create(['name' => 'South Africa', 'code' => 'ZA']);
        $region = Region::query()->create([
            'country_id' => $country->id,
            'name' => 'Stellenbosch',
        ]);
        $brand = Brand::query()->create([
            'country_id' => $country->id,
            'name' => 'Test Cellars',
            'status' => true,
        ]);
        $category = Category::query()->create([
            'name' => 'Red Wine',
            'status' => true,
        ]);
        $wine = Wine::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'region_id' => $region->id,
            'name' => 'Dashboard Malbec',
            'status' => true,
            'is_featured' => true,
        ]);
        WineVariant::query()->create([
            'wine_id' => $wine->id,
            'sku' => 'DASH-001',
            'volume_ml' => 750,
            'cost_price' => 80,
            'selling_price' => 140,
            'stock_quantity' => 2,
            'status' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Odyssey X Vino · Admin')
            ->assertSee('Catalog overview')
            ->assertSee('Active wines')
            ->assertSee('Wines by category')
            ->assertSee('Recently added wines')
            ->assertSee('Stock attention')
            ->assertSee('Dashboard Malbec');
    }

    public function test_countries_resource_is_available(): void
    {
        $admin = User::factory()->staffAdmin()->create(['status' => true]);

        $this->actingAs($admin)
            ->get('/admin/countries')
            ->assertOk();
    }
}
