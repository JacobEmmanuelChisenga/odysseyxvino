<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Region;
use App\Models\Wine;
use App\Models\WineImage;
use App\Models\WineVariant;
use Illuminate\Database\Seeder;

class WineSeeder extends Seeder
{
    public function run(): void
    {
        $red = Category::query()->where('name', 'Red Wine')->firstOrFail();
        $white = Category::query()->where('name', 'White Wine')->firstOrFail();
        $rose = Category::query()->where('name', 'Rosé')->firstOrFail();
        $sparkling = Category::query()->where('name', 'Sparkling')->firstOrFail();

        $kwv = Brand::query()->where('name', 'KWV')->firstOrFail();
        $nederburg = Brand::query()->where('name', 'Nederburg')->firstOrFail();
        $dubois = Brand::query()->where('name', 'Maison Dubois')->firstOrFail();
        $toscana = Brand::query()->where('name', 'Villa Toscana')->firstOrFail();

        $stellenbosch = Region::query()->where('name', 'Stellenbosch')->firstOrFail();
        $paarl = Region::query()->where('name', 'Paarl')->firstOrFail();
        $bordeaux = Region::query()->where('name', 'Bordeaux')->firstOrFail();
        $tuscany = Region::query()->where('name', 'Tuscany')->firstOrFail();

        $wines = [
            [
                'brand_id' => $kwv->id,
                'category_id' => $red->id,
                'region_id' => $stellenbosch->id,
                'name' => 'KWV Classic Cabernet Sauvignon',
                'description' => 'Bold blackcurrant notes with soft oak finish.',
                'alcohol_percentage' => 13.5,
                'body' => 'full',
                'sweetness' => 'dry',
                'tasting_notes' => 'Blackcurrant, cedar, vanilla',
                'food_pairing' => 'Grilled steak, braai meats',
                'selling_price' => 189.00,
                'cost_price' => 110.00,
                'vintage' => '2021',
                'volume_ml' => 750,
            ],
            [
                'brand_id' => $nederburg->id,
                'category_id' => $red->id,
                'region_id' => $paarl->id,
                'name' => 'Nederburg Baronne',
                'description' => 'Smooth everyday red blend popular across Zambia.',
                'alcohol_percentage' => 13.0,
                'body' => 'medium',
                'sweetness' => 'dry',
                'tasting_notes' => 'Plum, spice, soft tannins',
                'food_pairing' => 'Pasta, roast chicken',
                'selling_price' => 149.00,
                'cost_price' => 85.00,
                'vintage' => '2022',
                'volume_ml' => 750,
            ],
            [
                'brand_id' => $dubois->id,
                'category_id' => $red->id,
                'region_id' => $bordeaux->id,
                'name' => 'Maison Dubois Bordeaux Rouge',
                'description' => 'Classic Left Bank style with cassis and graphite.',
                'alcohol_percentage' => 13.0,
                'body' => 'full',
                'sweetness' => 'dry',
                'tasting_notes' => 'Cassis, graphite, tobacco',
                'food_pairing' => 'Lamb chops, hard cheese',
                'selling_price' => 320.00,
                'cost_price' => 190.00,
                'vintage' => '2019',
                'volume_ml' => 750,
            ],
            [
                'brand_id' => $toscana->id,
                'category_id' => $red->id,
                'region_id' => $tuscany->id,
                'name' => 'Villa Toscana Chianti Classico',
                'description' => 'Bright cherry acidity with herbal lift.',
                'alcohol_percentage' => 13.5,
                'body' => 'medium',
                'sweetness' => 'dry',
                'tasting_notes' => 'Cherry, oregano, leather',
                'food_pairing' => 'Tomato pasta, pizza',
                'selling_price' => 275.00,
                'cost_price' => 160.00,
                'vintage' => '2020',
                'volume_ml' => 750,
            ],
            [
                'brand_id' => $kwv->id,
                'category_id' => $white->id,
                'region_id' => $stellenbosch->id,
                'name' => 'KWV Chenin Blanc',
                'description' => 'Crisp tropical fruit with fresh acidity.',
                'alcohol_percentage' => 12.5,
                'body' => 'light',
                'sweetness' => 'off-dry',
                'tasting_notes' => 'Pineapple, pear, citrus',
                'food_pairing' => 'Fish, salads',
                'selling_price' => 135.00,
                'cost_price' => 78.00,
                'vintage' => '2023',
                'volume_ml' => 750,
            ],
            [
                'brand_id' => $nederburg->id,
                'category_id' => $white->id,
                'region_id' => $paarl->id,
                'name' => 'Nederburg Sauvignon Blanc',
                'description' => 'Zesty green apple and gooseberry.',
                'alcohol_percentage' => 12.0,
                'body' => 'light',
                'sweetness' => 'dry',
                'tasting_notes' => 'Gooseberry, lime, grass',
                'food_pairing' => 'Seafood, goat cheese',
                'selling_price' => 155.00,
                'cost_price' => 90.00,
                'vintage' => '2023',
                'volume_ml' => 750,
            ],
            [
                'brand_id' => $nederburg->id,
                'category_id' => $rose->id,
                'region_id' => $paarl->id,
                'name' => 'Nederburg Rosé',
                'description' => 'Light strawberry and watermelon refreshment.',
                'alcohol_percentage' => 12.0,
                'body' => 'light',
                'sweetness' => 'off-dry',
                'tasting_notes' => 'Strawberry, watermelon',
                'food_pairing' => 'Light salads, sundowners',
                'selling_price' => 145.00,
                'cost_price' => 82.00,
                'vintage' => '2023',
                'volume_ml' => 750,
            ],
            [
                'brand_id' => $kwv->id,
                'category_id' => $sparkling->id,
                'region_id' => $stellenbosch->id,
                'name' => 'KWV Cap Classique Brut',
                'description' => 'Fine mousse with citrus and brioche.',
                'alcohol_percentage' => 11.5,
                'body' => 'medium',
                'sweetness' => 'brut',
                'tasting_notes' => 'Citrus, brioche, apple',
                'food_pairing' => 'Celebrations, oysters',
                'selling_price' => 295.00,
                'cost_price' => 175.00,
                'vintage' => '2020',
                'volume_ml' => 750,
            ],
            [
                'brand_id' => $dubois->id,
                'category_id' => $white->id,
                'region_id' => $bordeaux->id,
                'name' => 'Maison Dubois Blanc Sec',
                'description' => 'Minerally dry white with lemon zest.',
                'alcohol_percentage' => 12.5,
                'body' => 'medium',
                'sweetness' => 'dry',
                'tasting_notes' => 'Lemon, flint, white peach',
                'food_pairing' => 'Chicken, grilled vegetables',
                'selling_price' => 240.00,
                'cost_price' => 140.00,
                'vintage' => '2022',
                'volume_ml' => 750,
            ],
            [
                'brand_id' => $toscana->id,
                'category_id' => $red->id,
                'region_id' => $tuscany->id,
                'name' => 'Villa Toscana Merlot',
                'description' => 'Plush plum and cocoa with velvet tannins.',
                'alcohol_percentage' => 14.0,
                'body' => 'full',
                'sweetness' => 'dry',
                'tasting_notes' => 'Plum, cocoa, sage',
                'food_pairing' => 'Beef stew, mushrooms',
                'selling_price' => 260.00,
                'cost_price' => 150.00,
                'vintage' => '2021',
                'volume_ml' => 750,
            ],
            [
                'brand_id' => $kwv->id,
                'category_id' => $red->id,
                'region_id' => $stellenbosch->id,
                'name' => 'KWV Pinotage Reserve',
                'description' => 'Signature South African Pinotage with smoke and dark berry.',
                'alcohol_percentage' => 14.0,
                'body' => 'full',
                'sweetness' => 'dry',
                'tasting_notes' => 'Blackberry, smoke, coffee',
                'food_pairing' => 'Braai, smoked brisket',
                'selling_price' => 210.00,
                'cost_price' => 125.00,
                'vintage' => '2020',
                'volume_ml' => 750,
            ],
            [
                'brand_id' => $nederburg->id,
                'category_id' => $white->id,
                'region_id' => $paarl->id,
                'name' => 'Nederburg Lyric',
                'description' => 'Easy-drinking aromatic white blend.',
                'alcohol_percentage' => 12.0,
                'body' => 'light',
                'sweetness' => 'semi-sweet',
                'tasting_notes' => 'Litchi, peach, floral',
                'food_pairing' => 'Spicy dishes, light desserts',
                'selling_price' => 125.00,
                'cost_price' => 70.00,
                'vintage' => '2023',
                'volume_ml' => 750,
            ],
        ];

        $wineImages = [
            'https://images.unsplash.com/photo-1510812431401-41d2faccd22c?w=600',
            'https://images.unsplash.com/photo-1506377247727-4b3caa5b30e5?w=600',
            'https://images.unsplash.com/photo-1474722883778-792e6b4f74e8?w=600',
            'https://images.unsplash.com/photo-1558346490-a5e1e26117bf?w=600',
            'https://images.unsplash.com/photo-1569529465841-dfecdab2033a?w=600',
            'https://images.unsplash.com/photo-1584917865441-de89ac76ad7c?w=600',
            'https://images.unsplash.com/photo-1547595628-c61a29f496f0?w=600',
            'https://images.unsplash.com/photo-1514362545857-3bc16c4c7b18?w=600',
            'https://images.unsplash.com/photo-1566417713940-b7a4a705f2cc?w=600',
            'https://images.unsplash.com/photo-1586370435739-0d6b1d04c031?w=600',
            'https://images.unsplash.com/photo-1553361371-9b22f78d7d45?w=600',
            'https://images.unsplash.com/photo-1567696158535-9a6db9601031?w=600',
        ];

        foreach ($wines as $index => $data) {
            $wine = Wine::query()->updateOrCreate(
                ['name' => $data['name'], 'brand_id' => $data['brand_id']],
                [
                    'category_id' => $data['category_id'],
                    'region_id' => $data['region_id'],
                    'description' => $data['description'],
                    'alcohol_percentage' => $data['alcohol_percentage'],
                    'body' => $data['body'],
                    'sweetness' => $data['sweetness'],
                    'tasting_notes' => $data['tasting_notes'],
                    'food_pairing' => $data['food_pairing'],
                    'status' => true,
                    'is_featured' => $index < 4,
                ]
            );

            $sku = 'WN-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);

            WineVariant::query()->updateOrCreate(
                ['sku' => $sku],
                [
                    'wine_id' => $wine->id,
                    'barcode' => '600'.str_pad((string) ($index + 1), 10, '0', STR_PAD_LEFT),
                    'vintage' => $data['vintage'],
                    'volume_ml' => $data['volume_ml'],
                    'packaging_type' => 'bottle',
                    'cost_price' => $data['cost_price'],
                    'selling_price' => $data['selling_price'],
                    'status' => true,
                    'stock_quantity' => 20 + ($index * 3),
                ]
            );

            if (! WineImage::query()->where('wine_id', $wine->id)->exists()) {
                WineImage::query()->create([
                    'wine_id' => $wine->id,
                    'image_path' => $wineImages[$index % count($wineImages)],
                    'is_primary' => true,
                    'sort_order' => 0,
                ]);
            }
        }
    }
}
