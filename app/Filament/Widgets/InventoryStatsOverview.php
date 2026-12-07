<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inventories\InventoryResource;
use App\Models\Inventory;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Support\AdminAccess;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InventoryStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Warehouse overview';

    protected ?string $description = 'Stock levels and recent movements.';

    public static function canView(): bool
    {
        return AdminAccess::can(['operations.inventory', 'operations.warehouses', 'catalog.wines']);
    }

    protected function getStats(): array
    {
        $warehouses = Warehouse::query()->where('status', true)->count();
        $skuLines = Inventory::query()->count();
        $lowStock = Inventory::query()->where('quantity', '<=', 5)->count();
        $movementsToday = StockMovement::query()->whereDate('created_at', today())->count();

        return [
            Stat::make('Warehouses', (string) $warehouses)
                ->description("{$skuLines} stock lines")
                ->descriptionIcon(Heroicon::OutlinedBuildingStorefront, IconPosition::Before)
                ->color('primary')
                ->url(InventoryResource::getUrl('index')),
            Stat::make('Low stock', (string) $lowStock)
                ->description('≤ 5 units')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle, IconPosition::Before)
                ->color($lowStock > 0 ? 'warning' : 'success')
                ->url(InventoryResource::getUrl('index')),
            Stat::make('Movements today', (string) $movementsToday)
                ->description('Stock in / out')
                ->descriptionIcon(Heroicon::OutlinedArrowsRightLeft, IconPosition::Before)
                ->color('success'),
        ];
    }
}
