<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\BookingStatsOverview;
use App\Filament\Widgets\CatalogStatsOverview;
use App\Filament\Widgets\DeliveryStatsOverview;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\LatestWines;
use App\Filament\Widgets\LowStockVariants;
use App\Filament\Widgets\PaymentsStatsOverview;
use App\Filament\Widgets\SalesStatsOverview;
use App\Filament\Widgets\WinesByCategoryChart;
use App\Providers\Filament\Concerns\ConfiguresStaffPanel;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    use ConfiguresStaffPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureStaffPanel($panel, 'admin')
            ->default()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources');
    }

    protected function panelWidgets(): array
    {
        return [
            SalesStatsOverview::class,
            PaymentsStatsOverview::class,
            DeliveryStatsOverview::class,
            BookingStatsOverview::class,
            LatestOrders::class,
            CatalogStatsOverview::class,
            WinesByCategoryChart::class,
            LatestWines::class,
            LowStockVariants::class,
        ];
    }
}
