<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Wine extends Model
{
    protected $fillable = [
        'brand_id',
        'category_id',
        'region_id',
        'name',
        'description',
        'alcohol_percentage',
        'body',
        'sweetness',
        'tasting_notes',
        'food_pairing',
        'status',
        'is_featured',
    ];

    protected $casts = [
        'status' => 'boolean',
        'is_featured' => 'boolean',
        'alcohol_percentage' => 'decimal:2',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(WineVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(WineImage::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('wines.status', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('wines.is_featured', true);
    }

    public function scopeWithCatalogAggregates(Builder $query): Builder
    {
        return $query
            ->withAvg(['reviews as average_rating' => fn ($q) => $q->where('status', true)], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($q) => $q->where('status', true)])
            ->withSum('variants as total_stock', 'stock_quantity')
            ->withMin('variants as price_from', 'selling_price')
            ->withMax('variants as price_to', 'selling_price');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if ($term === null || trim($term) === '') {
            return $query;
        }

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($term)).'%';

        return $query->where(function (Builder $builder) use ($like) {
            $builder->where('wines.name', 'like', $like)
                ->orWhere('wines.description', 'like', $like)
                ->orWhere('wines.tasting_notes', 'like', $like)
                ->orWhereHas('region', fn (Builder $region) => $region->where('name', 'like', $like))
                ->orWhereHas('brand', fn (Builder $brand) => $brand->where('name', 'like', $like))
                ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $like));
        });
    }

    public function scopeFilterCatalog(Builder $query, array $filters): Builder
    {
        if (! empty($filters['category_id'])) {
            $query->where('wines.category_id', $filters['category_id']);
        }

        if (! empty($filters['type'])) {
            $query->whereHas('category', function (Builder $category) use ($filters) {
                $category->where('name', 'like', '%'.$filters['type'].'%');
            });
        }

        if (isset($filters['min_price'])) {
            $query->whereHas('variants', function (Builder $variant) use ($filters) {
                $variant->where('status', true)
                    ->where('selling_price', '>=', $filters['min_price']);
            });
        }

        if (isset($filters['max_price'])) {
            $query->whereHas('variants', function (Builder $variant) use ($filters) {
                $variant->where('status', true)
                    ->where('selling_price', '<=', $filters['max_price']);
            });
        }

        if (($filters['availability'] ?? null) === 'in_stock') {
            $query->whereHas('variants', function (Builder $variant) {
                $variant->where('status', true)->where('stock_quantity', '>', 0);
            });
        }

        if (($filters['availability'] ?? null) === 'out_of_stock') {
            $query->whereDoesntHave('variants', function (Builder $variant) {
                $variant->where('status', true)->where('stock_quantity', '>', 0);
            });
        }

        if (! empty($filters['q'])) {
            $query->search($filters['q']);
        }

        return $query;
    }

    public function scopeTopRated(Builder $query): Builder
    {
        return $query
            ->whereHas('reviews', fn (Builder $reviews) => $reviews->where('status', true))
            ->orderByDesc(DB::raw('(
                select avg(rating) from reviews
                where reviews.wine_id = wines.id and reviews.status = 1
            )'));
    }
}
