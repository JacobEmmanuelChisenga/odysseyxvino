<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Inventories\InventoryResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Wines\WineResource;
use App\Filament\Widgets\CatalogStatsOverview;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\LatestWines;
use App\Filament\Widgets\LowStockVariants;
use App\Filament\Widgets\SalesStatsOverview;
use App\Providers\Filament\Concerns\ConfiguresStaffPanel;
use Filament\Panel;
use Filament\PanelProvider;

class StorePanelProvider extends PanelProvider
{
    use ConfiguresStaffPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureStaffPanel($panel, 'store');
    }

    protected function panelResources(): array
    {
        return [
            OrderResource::class,
            WineResource::class,
            CategoryResource::class,
            InventoryResource::class,
        ];
    }

    protected function panelWidgets(): array
    {
        return [
            SalesStatsOverview::class,
            LatestOrders::class,
            CatalogStatsOverview::class,
            LatestWines::class,
            LowStockVariants::class,
        ];
    }
}
