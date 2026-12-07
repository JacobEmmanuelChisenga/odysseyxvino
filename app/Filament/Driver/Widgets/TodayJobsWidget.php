<?php

namespace App\Filament\Driver\Widgets;

use App\Filament\Driver\Concerns\ConfiguresDriverDeliveryTable;
use App\Filament\Driver\Support\DriverWork;
use App\Support\AdminAccess;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TodayJobsWidget extends TableWidget
{
    use ConfiguresDriverDeliveryTable;

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = "Today's remaining jobs";

    public static function canView(): bool
    {
        return AdminAccess::isDriver();
    }

    public function table(Table $table): Table
    {
        return $this->driverDeliveryTable(
            $table,
            DriverWork::today()->whereIn('status', DriverWork::activeStatuses()),
        )->paginated(false);
    }
}
