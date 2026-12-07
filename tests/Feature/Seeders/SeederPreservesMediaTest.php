<?php

namespace Tests\Feature\Seeders;

use App\Models\Category;
use App\Models\Chef;
use App\Models\Package;
use App\Models\Wine;
use App\Models\WineImage;
use Database\Seeders\CategoryBrandRegionSeeder;
use Database\Seeders\PackageSeeder;
use Database\Seeders\WineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederPreservesMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_reseeding_keeps_admin_uploaded_images(): void
    {
        $this->seed([CategoryBrandRegionSeeder::class, WineSeeder::class, PackageSeeder::class]);

        $category = Category::query()->firstOrFail();
        $category->update(['image' => 'categories/uploaded.jpg']);

        $wine = Wine::query()->firstOrFail();
        WineImage::query()->where('wine_id', $wine->id)->update([
            'image_path' => 'wines/uploaded.jpg',
            'is_primary' => false,
        ]);

        $package = Package::query()->firstOrFail();
        $package->update(['cover_image' => 'packages/uploaded.jpg']);

        $chef = Chef::query()->firstOrFail();
        $chef->update(['photo' => 'chefs/uploaded.jpg']);

        $this->seed([CategoryBrandRegionSeeder::class, WineSeeder::class, PackageSeeder::class]);

        $this->assertSame('categories/uploaded.jpg', $category->fresh()->image);
        $this->assertSame('packages/uploaded.jpg', $package->fresh()->cover_image);
        $this->assertSame('chefs/uploaded.jpg', $chef->fresh()->photo);

        $images = WineImage::query()->where('wine_id', $wine->id)->pluck('image_path');
        $this->assertSame(['wines/uploaded.jpg'], $images->all());
    }
}