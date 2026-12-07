<?php

namespace App\Filament\Driver\Pages;

use App\Filament\Driver\Concerns\ConfiguresDriverDeliveryTable;
use App\Filament\Driver\Support\DriverWork;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use UnitEnum;

class TodayDeliveries extends DriverPage implements HasTable
{
    use ConfiguresDriverDeliveryTable;
    use InteractsWithTable;

    protected static ?string $slug = 'today';

    protected static ?string $title = "Today's deliveries";

    protected static ?string $navigationLabel = "Today's deliveries";

    protected static ?int $navigationSort = 1;

    protected static string|UnitEnum|null $navigationGroup = 'Today';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.driver.pages.list-deliveries';

    public static function canAccess(): bool
    {
        return AdminAccess::isDriver();
    }

    public static function getNavigationBadge(): ?string
    {
        $count = DriverWork::today()->whereIn('status', DriverWork::activeStatuses())->count();

        return $count > 0 ? (string) $count : null;
    }

    public function table(Table $table): Table
    {
        return $this->driverDeliveryTable($table, DriverWork::today());
    }
}
