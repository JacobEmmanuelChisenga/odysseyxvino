<?php

namespace App\Filament\Resources\DeliveryDrivers;

use App\Filament\Resources\DeliveryDrivers\Pages\CreateDeliveryDriver;
use App\Filament\Resources\DeliveryDrivers\Pages\EditDeliveryDriver;
use App\Filament\Resources\DeliveryDrivers\Pages\ListDeliveryDrivers;
use App\Filament\Resources\DeliveryDrivers\Pages\ViewDeliveryDriver;
use App\Filament\Resources\DeliveryDrivers\Schemas\DeliveryDriverForm;
use App\Filament\Resources\DeliveryDrivers\Schemas\DeliveryDriverInfolist;
use App\Filament\Resources\DeliveryDrivers\Tables\DeliveryDriversTable;
use App\Filament\Concerns\ChecksStaffPermission;
use App\Models\DeliveryDriver;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class DeliveryDriverResource extends Resource
{
    use ChecksStaffPermission;

    protected static string|array|null $staffPermission = 'operations.drivers';

    protected static ?string $model = DeliveryDriver::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Drivers';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user');
    }

    public static function form(Schema $schema): Schema
    {
        return DeliveryDriverForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DeliveryDriverInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeliveryDriversTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeliveryDrivers::route('/'),
            'create' => CreateDeliveryDriver::route('/create'),
            'view' => ViewDeliveryDriver::route('/{record}'),
            'edit' => EditDeliveryDriver::route('/{record}/edit'),
        ];
    }
}
