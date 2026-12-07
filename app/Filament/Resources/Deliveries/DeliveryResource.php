<?php

namespace App\Filament\Resources\Deliveries;

use App\Filament\Resources\Deliveries\Pages\CreateDelivery;
use App\Filament\Resources\Deliveries\Pages\EditDelivery;
use App\Filament\Resources\Deliveries\Pages\ListDeliveries;
use App\Filament\Resources\Deliveries\Pages\ViewDelivery;
use App\Filament\Resources\Deliveries\Schemas\DeliveryForm;
use App\Filament\Resources\Deliveries\Schemas\DeliveryInfolist;
use App\Filament\Resources\Deliveries\Tables\DeliveriesTable;
use App\Filament\Concerns\ChecksStaffPermission;
use App\Models\Delivery;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class DeliveryResource extends Resource
{
    use ChecksStaffPermission;

    protected static string|array|null $staffPermission = ['operations.deliveries', 'operations.deliveries.own'];

    protected static ?string $model = Delivery::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return AdminAccess::can('operations.deliveries') ? 'Deliveries' : 'My deliveries';
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()
            ->whereIn('status', ['pending', 'assigned', 'picked_up', 'in_transit'])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['order.user', 'deliveryDriver.user'])
            ->latest('id');

        if (AdminAccess::can('operations.deliveries')) {
            return $query;
        }

        $driverId = AdminAccess::user()?->deliveryDriver?->id;

        return $query->where('delivery_driver_id', $driverId ?: 0);
    }

    public static function form(Schema $schema): Schema
    {
        return DeliveryForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DeliveryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeliveriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeliveries::route('/'),
            'create' => CreateDelivery::route('/create'),
            'view' => ViewDelivery::route('/{record}'),
            'edit' => EditDelivery::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return AdminAccess::can('operations.deliveries');
    }
}
