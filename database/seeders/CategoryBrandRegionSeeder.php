<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\Region;
use Illuminate\Database\Seeder;

class CategoryBrandRegionSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Red Wine', 'description' => 'Full-bodied and light red wines'],
            ['name' => 'White Wine', 'description' => 'Crisp and aromatic white wines'],
            ['name' => 'Rosé', 'description' => 'Fresh and fruity rosés'],
            ['name' => 'Sparkling', 'description' => 'Champagne and sparkling wines'],
            ['name' => 'Dessert Wine', 'description' => 'Sweet wines for dessert pairing'],
        ];

        $categoryImages = [
            'Red Wine' => 'https://images.unsplash.com/photo-1510812431401-41d2faccd22c?w=400',
            'White Wine' => 'https://images.unsplash.com/photo-1567696158535-9a6db9601031?w=400',
            'Rosé' => 'https://images.unsplash.com/photo-1558346490-a5e1e26117bf?w=400',
            'Sparkling' => 'https://images.unsplash.com/photo-1547595628-c61a29f496f0?w=400',
            'Dessert Wine' => 'https://images.unsplash.com/photo-1586370435739-0d6b1d04c031?w=400',
        ];

        foreach ($categories as $category) {
            $model = Category::query()->updateOrCreate(
                ['name' => $category['name']],
                $category + ['status' => true]
            );

            if (blank($model->image)) {
                $model->update(['image' => $categoryImages[$category['name']] ?? null]);
            }
        }

        $southAfrica = Country::query()->firstOrCreate(
            ['code' => 'ZA'],
            ['name' => 'South Africa']
        );

        $france = Country::query()->firstOrCreate(
            ['code' => 'FR'],
            ['name' => 'France']
        );

        $italy = Country::query()->firstOrCreate(
            ['code' => 'IT'],
            ['name' => 'Italy']
        );

        $regions = [
            ['country_id' => $southAfrica->id, 'name' => 'Stellenbosch', 'description' => 'Premier SA wine region'],
            ['country_id' => $southAfrica->id, 'name' => 'Paarl', 'description' => 'Warm climate valley'],
            ['country_id' => $france->id, 'name' => 'Bordeaux', 'description' => 'Classic French reds'],
            ['country_id' => $italy->id, 'name' => 'Tuscany', 'description' => 'Chianti and Super Tuscans'],
        ];

        foreach ($regions as $region) {
            Region::query()->firstOrCreate(
                ['country_id' => $region['country_id'], 'name' => $region['name']],
                $region
            );
        }

        $brands = [
            ['country_id' => $southAfrica->id, 'name' => 'KWV', 'description' => 'South African heritage producer'],
            ['country_id' => $southAfrica->id, 'name' => 'Nederburg', 'description' => 'Award-winning Stellenbosch winery'],
            ['country_id' => $france->id, 'name' => 'Maison Dubois', 'description' => 'Bordeaux négociant'],
            ['country_id' => $italy->id, 'name' => 'Villa Toscana', 'description' => 'Tuscan family estate'],
        ];

        foreach ($brands as $brand) {
            Brand::query()->firstOrCreate(
                ['name' => $brand['name']],
                $brand + ['status' => true]
            );
        }
    }
}
