<?php

namespace App\Filament\Driver\Resources\Deliveries;

use App\Filament\Driver\Resources\Deliveries\Pages\ListMyDeliveries;
use App\Filament\Driver\Resources\Deliveries\Pages\ViewMyDelivery;
use App\Filament\Driver\Support\DriverWork;
use App\Models\Delivery;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MyDeliveryResource extends Resource
{
    protected static ?string $model = Delivery::class;

    protected static ?string $recordTitleAttribute = 'id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Deliveries';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'All jobs';

    protected static ?string $modelLabel = 'delivery';

    protected static ?string $pluralModelLabel = 'my deliveries';

    protected static ?string $slug = 'deliveries';

    public static function getNavigationBadge(): ?string
    {
        $count = DriverWork::active()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function canAccess(): bool
    {
        return AdminAccess::isDriver();
    }

    public static function getEloquentQuery(): Builder
    {
        $driverId = AdminAccess::user()?->deliveryDriver?->id;

        return parent::getEloquentQuery()
            ->with(['order.user', 'deliveryTimeSlot'])
            ->where('delivery_driver_id', $driverId ?: 0)
            ->latest('id');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MyDeliveryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MyDeliveriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMyDeliveries::route('/'),
            'view' => ViewMyDelivery::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
