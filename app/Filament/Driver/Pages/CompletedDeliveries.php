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

class CompletedDeliveries extends DriverPage implements HasTable
{
    use ConfiguresDriverDeliveryTable;
    use InteractsWithTable;

    protected static ?string $slug = 'completed';

    protected static ?string $title = 'Completed';

    protected static ?string $navigationLabel = 'Completed';

    protected static ?int $navigationSort = 2;

    protected static string|UnitEnum|null $navigationGroup = 'Deliveries';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.driver.pages.list-deliveries';

    public static function canAccess(): bool
    {
        return AdminAccess::isDriver();
    }

    public function table(Table $table): Table
    {
        return $this->driverDeliveryTable($table, DriverWork::completed());
    }
}
