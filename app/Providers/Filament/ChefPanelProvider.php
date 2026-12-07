<?php

namespace App\Providers\Filament;

use App\Filament\Chef\Resources\Bookings\MyBookingResource;
use App\Filament\Widgets\AssignedBookings;
use App\Filament\Widgets\ChefStatsOverview;
use App\Providers\Filament\Concerns\ConfiguresStaffPanel;
use Filament\Panel;
use Filament\PanelProvider;

class ChefPanelProvider extends PanelProvider
{
    use ConfiguresStaffPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureStaffPanel($panel, 'chef');
    }

    protected function navigationGroups(): array
    {
        return [
            'Experiences',
            'Settings',
        ];
    }

    protected function panelResources(): array
    {
        return [
            MyBookingResource::class,
        ];
    }

    protected function panelWidgets(): array
    {
        return [
            ChefStatsOverview::class,
            AssignedBookings::class,
        ];
    }
}
