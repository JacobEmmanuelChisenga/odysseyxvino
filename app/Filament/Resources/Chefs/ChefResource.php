<?php

namespace App\Filament\Resources\Chefs;

use App\Filament\Resources\Chefs\Pages\CreateChef;
use App\Filament\Resources\Chefs\Pages\EditChef;
use App\Filament\Resources\Chefs\Pages\ListChefs;
use App\Filament\Resources\Chefs\Schemas\ChefForm;
use App\Filament\Resources\Chefs\Tables\ChefsTable;
use App\Filament\Concerns\ChecksStaffPermission;
use App\Models\Chef;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ChefResource extends Resource
{
    use ChecksStaffPermission;

    protected static string|array|null $staffPermission = ['experiences.chefs'];

    protected static ?string $model = Chef::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Experiences';

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return 'Chefs';
    }

    public static function form(Schema $schema): Schema
    {
        return ChefForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ChefsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return AdminAccess::can('experiences.chefs');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChefs::route('/'),
            'create' => CreateChef::route('/create'),
            'edit' => EditChef::route('/{record}/edit'),
        ];
    }
}
