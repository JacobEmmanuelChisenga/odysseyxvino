<?php

namespace App\Services\Catalog;

use App\Models\Wine;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class WineCatalogService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 15);

        return Wine::query()
            ->active()
            ->withCatalogAggregates()
            ->with([
                'category:id,name',
                'brand:id,name',
                'region:id,name',
                'images',
                'variants' => fn ($q) => $q->where('status', true)->orderBy('selling_price'),
            ])
            ->filterCatalog($filters)
            ->orderByDesc('total_stock')
            ->latest('wines.id')
            ->paginate($perPage);
    }

    public function featured(int $limit = 10): Collection
    {
        return Cache::remember("catalog.featured.{$limit}", now()->addMinutes(2), function () use ($limit) {
            return Wine::query()
                ->active()
                ->featured()
                ->withCatalogAggregates()
                ->with([
                    'category:id,name',
                    'brand:id,name',
                    'region:id,name',
                    'images',
                    'variants' => fn ($q) => $q->where('status', true)->orderBy('selling_price'),
                ])
                ->latest('wines.id')
                ->limit($limit)
                ->get();
        });
    }

    public function topRated(int $limit = 10): Collection
    {
        return Wine::query()
            ->active()
            ->withCatalogAggregates()
            ->with([
                'category:id,name',
                'brand:id,name',
                'region:id,name',
                'images',
                'variants' => fn ($q) => $q->where('status', true)->orderBy('selling_price'),
            ])
            ->topRated()
            ->limit($limit)
            ->get();
    }

    public function detail(int $wineId): Wine
    {
        return Wine::query()
            ->active()
            ->withCatalogAggregates()
            ->with([
                'category:id,name',
                'brand:id,name',
                'region:id,name,country_id',
                'region.country:id,name,code',
                'images',
                'variants' => fn ($q) => $q->where('status', true)->orderBy('selling_price'),
                'reviews' => fn ($q) => $q->where('status', true)->latest()->limit(20),
            ])
            ->findOrFail($wineId);
    }
}
