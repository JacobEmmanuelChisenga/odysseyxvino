<?php

namespace App\Filament\Driver\Pages;

use App\Filament\Driver\Widgets\DriverStatsOverview;
use App\Filament\Driver\Widgets\TodayJobsWidget;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class DriverHome extends Dashboard
{
    protected static string $routePath = '/';

    protected static ?string $navigationLabel = 'Home';

    protected static ?string $title = 'Today';

    protected static ?int $navigationSort = -2;

    protected static string|UnitEnum|null $navigationGroup = 'Today';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public static function canAccess(): bool
    {
        return AdminAccess::isDriver();
    }

    public function getWidgets(): array
    {
        return [
            DriverStatsOverview::class,
            TodayJobsWidget::class,
        ];
    }
}
