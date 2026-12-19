<?php

namespace App\Filament\Warehouse\Resources\BranchOrders;

use App\Filament\Warehouse\Resources\BranchOrders\Pages\ListBranchOrders;
use App\Filament\Warehouse\Resources\BranchOrders\Pages\ViewBranchOrder;
use App\Models\Order;
use App\Services\Dispatch\BranchOrderService;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class BranchOrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $slug = 'branch-orders';

    protected static ?string $navigationLabel = 'Branch orders';

    protected static ?string $modelLabel = 'branch order';

    protected static ?string $pluralModelLabel = 'branch orders';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $role = AdminAccess::normalizedRole();

        return $role === 'warehouse' || AdminAccess::can('operations.branch_orders');
    }

    public static function getEloquentQuery(): Builder
    {
        $user = AdminAccess::user();
        $query = parent::getEloquentQuery()->with([
            'user',
            'warehouse',
            'items.wineVariant.wine',
            'statusEvents.user',
        ]);

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        return app(BranchOrderService::class)->queryFor($user);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()
            ->whereIn('order_status', ['pending', 'confirmed', 'processing', 'packed'])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BranchOrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BranchOrdersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBranchOrders::route('/'),
            'view' => ViewBranchOrder::route('/{record}'),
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
