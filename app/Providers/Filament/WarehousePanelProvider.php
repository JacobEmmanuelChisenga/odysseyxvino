<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Inventories\InventoryResource;
use App\Filament\Resources\StockTransfers\StockTransferResource;
use App\Filament\Resources\Warehouses\WarehouseResource;
use App\Filament\Resources\Wines\WineResource;
use App\Filament\Warehouse\Resources\BranchOrders\BranchOrderResource;
use App\Filament\Warehouse\Widgets\BranchFulfilmentStats;
use App\Filament\Widgets\CatalogStatsOverview;
use App\Filament\Widgets\InventoryStatsOverview;
use App\Filament\Widgets\LowStockVariants;
use App\Providers\Filament\Concerns\ConfiguresStaffPanel;
use Filament\Panel;
use Filament\PanelProvider;

class WarehousePanelProvider extends PanelProvider
{
    use ConfiguresStaffPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureStaffPanel($panel, 'warehouse');
    }

    protected function panelResources(): array
    {
        return [
            BranchOrderResource::class,
            WineResource::class,
            InventoryResource::class,
            WarehouseResource::class,
            StockTransferResource::class,
        ];
    }

    protected function panelWidgets(): array
    {
        return [
            BranchFulfilmentStats::class,
            InventoryStatsOverview::class,
            CatalogStatsOverview::class,
            LowStockVariants::class,
        ];
    }
}
