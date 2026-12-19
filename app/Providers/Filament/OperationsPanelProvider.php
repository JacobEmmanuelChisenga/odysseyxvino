<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Chefs\ChefResource;
use App\Filament\Resources\Deliveries\DeliveryResource;
use App\Filament\Resources\DeliveryDrivers\DeliveryDriverResource;
use App\Filament\Resources\DeliveryZones\DeliveryZoneResource;
use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use App\Filament\Resources\Inventories\InventoryResource;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Packages\PackageResource;
use App\Filament\Resources\StockTransfers\StockTransferResource;
use App\Filament\Resources\Warehouses\WarehouseResource;
use App\Filament\Widgets\DeliveryStatsOverview;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\LowStockVariants;
use App\Filament\Widgets\OpenDeliveriesWidget;
use App\Filament\Widgets\SalesStatsOverview;
use App\Providers\Filament\Concerns\ConfiguresStaffPanel;
use Filament\Panel;
use Filament\PanelProvider;

class OperationsPanelProvider extends PanelProvider
{
    use ConfiguresStaffPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureStaffPanel($panel, 'operations');
    }

    protected function panelResources(): array
    {
        return [
            OrderResource::class,
            DeliveryResource::class,
            DeliveryDriverResource::class,
            DeliveryZoneResource::class,
            InventoryResource::class,
            WarehouseResource::class,
            StockTransferResource::class,
            PackageResource::class,
            ChefResource::class,
            MenuResource::class,
            ExperienceBookingResource::class,
        ];
    }

    protected function panelWidgets(): array
    {
        return [
            DeliveryStatsOverview::class,
            SalesStatsOverview::class,
            LatestOrders::class,
            OpenDeliveriesWidget::class,
            LowStockVariants::class,
        ];
    }
}
