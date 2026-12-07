<?php

namespace Tests\Feature\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\Region;
use App\Models\Review;
use App\Models\User;
use App\Models\Wine;
use App\Models\WineVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WineCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_wines_with_pagination_and_filters(): void
    {
        [$red, $white] = $this->seedCatalogBase();

        $redWine = $this->makeWine('Cabernet Estate', $red, 180, 12, featured: true);
        $this->makeWine('Chenin Fresh', $white, 120, 8);

        $response = $this->getJson('/api/v1/wines?category_id='.$red->id.'&min_price=150&availability=in_stock');

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', $redWine->name)
            ->assertJsonPath('data.0.currency', 'ZMW')
            ->assertJsonPath('data.0.in_stock', true);
    }

    public function test_can_search_wines_by_name_and_region(): void
    {
        [$red] = $this->seedCatalogBase();
        $this->makeWine('Moonlight Merlot', $red, 200, 10);

        $this->getJson('/api/v1/wines?q=Moonlight')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Moonlight Merlot');

        $this->getJson('/api/v1/wines?q=Stellenbosch')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_featured_and_top_rated_endpoints(): void
    {
        [$red] = $this->seedCatalogBase();

        $featured = $this->makeWine('Featured Red', $red, 210, 15, featured: true);
        $top = $this->makeWine('Top Rated Red', $red, 250, 15);
        $low = $this->makeWine('Average Red', $red, 160, 15);

        $reviewer = User::factory()->create();
        Review::query()->create([
            'user_id' => $reviewer->id,
            'wine_id' => $top->id,
            'rating' => 5,
            'comment' => 'Excellent',
            'status' => true,
        ]);
        Review::query()->create([
            'user_id' => User::factory()->create()->id,
            'wine_id' => $low->id,
            'rating' => 2,
            'comment' => 'Okay',
            'status' => true,
        ]);

        $this->getJson('/api/v1/wines/featured')
            ->assertOk()
            ->assertJsonPath('data.0.id', $featured->id);

        $this->getJson('/api/v1/wines/top-rated')
            ->assertOk()
            ->assertJsonPath('data.0.id', $top->id);
    }

    public function test_can_show_wine_detail_with_variants_and_gallery_fields(): void
    {
        [$red] = $this->seedCatalogBase();
        $wine = $this->makeWine('Detail Malbec', $red, 195, 0);

        $response = $this->getJson('/api/v1/wines/'.$wine->id);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Detail Malbec')
            ->assertJsonPath('data.in_stock', false)
            ->assertJsonPath('data.variants.0.selling_price', 195)
            ->assertJsonStructure([
                'data' => [
                    'category',
                    'brand',
                    'region',
                    'variants',
                    'images',
                    'food_pairing',
                    'average_rating',
                ],
            ]);
    }

    public function test_can_list_categories(): void
    {
        $this->seedCatalogBase();

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Red Wine');
    }

    public function test_wishlist_requires_auth_and_supports_add_list_remove(): void
    {
        [$red] = $this->seedCatalogBase();
        $wine = $this->makeWine('Wishlist Pinot', $red, 175, 9);
        $user = User::factory()->create();

        $this->postJson('/api/v1/wishlist/'.$wine->id)->assertUnauthorized();

        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/wishlist/'.$wine->id)
            ->assertCreated();

        $this->withToken($token)
            ->getJson('/api/v1/wishlist')
            ->assertOk()
            ->assertJsonPath('data.0.id', $wine->id);

        $this->assertDatabaseHas('wishlist_items', [
            'wine_id' => $wine->id,
        ]);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->deleteJson('/api/v1/wishlist/'.$wine->id)
            ->assertOk();

        $this->assertDatabaseMissing('wishlist_items', [
            'wine_id' => $wine->id,
        ]);
    }

    /**
     * @return array{0: Category, 1: Category}
     */
    private function seedCatalogBase(): array
    {
        $country = Country::query()->create(['name' => 'South Africa', 'code' => 'ZA']);
        Region::query()->create([
            'country_id' => $country->id,
            'name' => 'Stellenbosch',
            'description' => 'Premier wine region',
        ]);
        Brand::query()->create([
            'country_id' => $country->id,
            'name' => 'Test Cellars',
            'status' => true,
        ]);

        $red = Category::query()->create([
            'name' => 'Red Wine',
            'description' => 'Reds',
            'status' => true,
        ]);
        $white = Category::query()->create([
            'name' => 'White Wine',
            'description' => 'Whites',
            'status' => true,
        ]);

        return [$red, $white];
    }

    private function makeWine(
        string $name,
        Category $category,
        float $price,
        int $stock,
        bool $featured = false,
    ): Wine {
        $brand = Brand::query()->firstOrFail();
        $region = Region::query()->firstOrFail();

        $wine = Wine::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'region_id' => $region->id,
            'name' => $name,
            'description' => $name.' description',
            'alcohol_percentage' => 13.5,
            'body' => 'medium',
            'sweetness' => 'dry',
            'tasting_notes' => 'Berry notes',
            'food_pairing' => 'Steak',
            'status' => true,
            'is_featured' => $featured,
        ]);

        WineVariant::query()->create([
            'wine_id' => $wine->id,
            'sku' => 'SKU-'.$wine->id,
            'vintage' => '2022',
            'volume_ml' => 750,
            'packaging_type' => 'bottle',
            'cost_price' => $price * 0.6,
            'selling_price' => $price,
            'status' => true,
            'stock_quantity' => $stock,
        ]);

        return $wine->fresh(['variants', 'category', 'brand', 'region']);
    }
}
