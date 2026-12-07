<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Chefs\ChefResource;
use App\Filament\Resources\ExperienceAddons\ExperienceAddonResource;
use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\PackageCategories\PackageCategoryResource;
use App\Filament\Resources\Packages\PackageResource;
use App\Filament\Widgets\BookingStatsOverview;
use App\Filament\Widgets\UnassignedChefBookings;
use App\Filament\Widgets\UpcomingBookings;
use App\Providers\Filament\Concerns\ConfiguresStaffPanel;
use Filament\Panel;
use Filament\PanelProvider;

class ExperiencesPanelProvider extends PanelProvider
{
    use ConfiguresStaffPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureStaffPanel($panel, 'experiences');
    }

    protected function panelResources(): array
    {
        return [
            PackageResource::class,
            PackageCategoryResource::class,
            ChefResource::class,
            MenuResource::class,
            ExperienceAddonResource::class,
            ExperienceBookingResource::class,
        ];
    }

    protected function panelWidgets(): array
    {
        return [
            BookingStatsOverview::class,
            UpcomingBookings::class,
            UnassignedChefBookings::class,
        ];
    }
}
