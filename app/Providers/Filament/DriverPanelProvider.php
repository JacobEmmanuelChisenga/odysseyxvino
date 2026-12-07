<?php

namespace App\Providers\Filament;

use App\Filament\Driver\Pages\ActiveDeliveries;
use App\Filament\Driver\Pages\CompletedDeliveries;
use App\Filament\Driver\Pages\DriverHome;
use App\Filament\Driver\Pages\TodayDeliveries;
use App\Filament\Driver\Resources\Deliveries\MyDeliveryResource;
use App\Providers\Filament\Concerns\ConfiguresStaffPanel;
use Filament\Panel;
use Filament\PanelProvider;

class DriverPanelProvider extends PanelProvider
{
    use ConfiguresStaffPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureStaffPanel($panel, 'driver');
    }

    protected function includeSharedDashboard(): bool
    {
        return false;
    }

    protected function navigationGroups(): array
    {
        return [
            'Today',
            'Deliveries',
            'Settings',
        ];
    }

    protected function panelPages(): array
    {
        return [
            DriverHome::class,
            TodayDeliveries::class,
            ActiveDeliveries::class,
            CompletedDeliveries::class,
        ];
    }

    protected function panelResources(): array
    {
        return [
            MyDeliveryResource::class,
        ];
    }
}
