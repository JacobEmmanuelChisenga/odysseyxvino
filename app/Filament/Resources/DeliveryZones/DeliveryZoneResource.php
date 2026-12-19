<?php

namespace App\Filament\Resources\DeliveryZones;

use App\Filament\Resources\DeliveryZones\Pages\CreateDeliveryZone;
use App\Filament\Resources\DeliveryZones\Pages\EditDeliveryZone;
use App\Filament\Resources\DeliveryZones\Pages\ListDeliveryZones;
use App\Filament\Resources\DeliveryZones\Pages\ViewDeliveryZone;
use App\Filament\Resources\DeliveryZones\Schemas\DeliveryZoneForm;
use App\Filament\Resources\DeliveryZones\Schemas\DeliveryZoneInfolist;
use App\Filament\Resources\DeliveryZones\Tables\DeliveryZonesTable;
use App\Filament\Concerns\ChecksStaffPermission;
use App\Models\DeliveryZone;
use App\Support\AdminAccess;
use Illuminate\Database\Eloquent\Builder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DeliveryZoneResource extends Resource
{
    use ChecksStaffPermission;

    protected static string|array|null $staffPermission = 'operations.zones';

    protected static ?string $model = DeliveryZone::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Delivery zones';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('warehouse');
        $user = AdminAccess::user();

        if ($user && ! AdminAccess::isAdmin($user) && $user->role === 'warehouse') {
            $query->whereHas('warehouse', fn (Builder $warehouses) => $warehouses->where('manager_id', $user->id));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return DeliveryZoneForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DeliveryZoneInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeliveryZonesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeliveryZones::route('/'),
            'create' => CreateDeliveryZone::route('/create'),
            'view' => ViewDeliveryZone::route('/{record}'),
            'edit' => EditDeliveryZone::route('/{record}/edit'),
        ];
    }
}
