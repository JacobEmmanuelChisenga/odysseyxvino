<?php

namespace App\Filament\Resources\PackageCategories;

use App\Filament\Resources\PackageCategories\Pages\CreatePackageCategory;
use App\Filament\Resources\PackageCategories\Pages\EditPackageCategory;
use App\Filament\Resources\PackageCategories\Pages\ListPackageCategories;
use App\Filament\Resources\PackageCategories\Schemas\PackageCategoryForm;
use App\Filament\Resources\PackageCategories\Tables\PackageCategoriesTable;
use App\Filament\Concerns\ChecksStaffPermission;
use App\Models\PackageCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PackageCategoryResource extends Resource
{
    use ChecksStaffPermission;

    protected static string|array|null $staffPermission = 'experiences.packages';

    protected static ?string $model = PackageCategory::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Package categories';

    public static function form(Schema $schema): Schema
    {
        return PackageCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PackageCategoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPackageCategories::route('/'),
            'create' => CreatePackageCategory::route('/create'),
            'edit' => EditPackageCategory::route('/{record}/edit'),
        ];
    }
}
