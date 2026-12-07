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

class ActiveDeliveries extends DriverPage implements HasTable
{
    use ConfiguresDriverDeliveryTable;
    use InteractsWithTable;

    protected static ?string $slug = 'active';

    protected static ?string $title = 'Active jobs';

    protected static ?string $navigationLabel = 'Active jobs';

    protected static ?int $navigationSort = 1;

    protected static string|UnitEnum|null $navigationGroup = 'Deliveries';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.driver.pages.list-deliveries';

    public static function canAccess(): bool
    {
        return AdminAccess::isDriver();
    }

    public static function getNavigationBadge(): ?string
    {
        $count = DriverWork::active()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public function table(Table $table): Table
    {
        return $this->driverDeliveryTable($table, DriverWork::active());
    }
}
