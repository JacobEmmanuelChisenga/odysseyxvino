<?php

namespace App\Filament\Widgets;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Wine;
use App\Models\WineVariant;
use App\Support\AdminAccess;
use App\Support\Currency;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CatalogStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return AdminAccess::can('catalog.wines');
    }

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Catalog overview';

    protected ?string $description = 'Live snapshot of products, stock health, and merchandising.';

    protected function getStats(): array
    {
        $activeWines = Wine::query()->where('status', true)->count();
        $featuredWines = Wine::query()->where('is_featured', true)->where('status', true)->count();
        $categories = Category::query()->where('status', true)->count();
        $brands = Brand::query()->where('status', true)->count();
        $lowStock = WineVariant::query()
            ->where('status', true)
            ->where('stock_quantity', '>', 0)
            ->where('stock_quantity', '<=', 5)
            ->count();
        $outOfStock = WineVariant::query()
            ->where('status', true)
            ->where('stock_quantity', '<=', 0)
            ->count();
        $inventoryValue = (float) WineVariant::query()
            ->where('status', true)
            ->selectRaw('coalesce(sum(selling_price * stock_quantity), 0) as value')
            ->value('value');

        return [
            Stat::make('Active wines', (string) $activeWines)
                ->description("{$featuredWines} featured on home")
                ->descriptionIcon(Heroicon::OutlinedSparkles, IconPosition::Before)
                ->chart($this->sparklineForModel(Wine::class))
                ->color('success')
                ->url(route('filament.admin.resources.wines.index')),
            Stat::make('Catalog breadth', "{$categories} categories")
                ->description("{$brands} active brands")
                ->descriptionIcon(Heroicon::OutlinedRectangleGroup, IconPosition::Before)
                ->color('primary')
                ->url(route('filament.admin.resources.categories.index')),
            Stat::make('Low stock SKUs', (string) $lowStock)
                ->description("{$outOfStock} out of stock")
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle, IconPosition::Before)
                ->color($lowStock + $outOfStock > 0 ? 'warning' : 'success'),
            Stat::make('Inventory value', Currency::format($inventoryValue))
                ->description('Selling price × stock (ZMW)')
                ->descriptionIcon(Heroicon::OutlinedBanknotes, IconPosition::Before)
                ->color('info'),
        ];
    }

    /**
     * @return list<int>
     */
    private function sparklineForModel(string $model): array
    {
        $points = [];

        for ($days = 6; $days >= 0; $days--) {
            $points[] = $model::query()
                ->whereDate('created_at', '<=', now()->subDays($days)->toDateString())
                ->count();
        }

        return $points;
    }
}
