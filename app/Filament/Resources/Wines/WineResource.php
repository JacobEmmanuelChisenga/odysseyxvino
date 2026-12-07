<?php

namespace App\Filament\Resources\Wines;

use App\Filament\Resources\Wines\Pages\CreateWine;
use App\Filament\Resources\Wines\Pages\EditWine;
use App\Filament\Resources\Wines\Pages\ListWines;
use App\Filament\Resources\Wines\Pages\ViewWine;
use App\Filament\Resources\Wines\Schemas\WineForm;
use App\Filament\Resources\Wines\Schemas\WineInfolist;
use App\Filament\Resources\Wines\Tables\WinesTable;
use App\Filament\Concerns\ChecksStaffPermission;
use App\Models\Wine;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class WineResource extends Resource
{
    use ChecksStaffPermission;

    protected static string|array|null $staffPermission = 'catalog.wines';

    protected static ?string $model = Wine::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Wines';

    protected static ?string $modelLabel = 'wine';

    protected static ?string $pluralModelLabel = 'wines';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['brand', 'category', 'region', 'images', 'variants'])
            ->withMin('variants', 'selling_price')
            ->withSum('variants', 'stock_quantity');
    }

    public static function form(Schema $schema): Schema
    {
        return WineForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return WineInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WinesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWines::route('/'),
            'create' => CreateWine::route('/create'),
            'view' => ViewWine::route('/{record}'),
            'edit' => EditWine::route('/{record}/edit'),
        ];
    }
}
