<?php

namespace App\Filament\Resources\ExperienceAddons;

use App\Filament\Resources\ExperienceAddons\Pages\CreateExperienceAddon;
use App\Filament\Resources\ExperienceAddons\Pages\EditExperienceAddon;
use App\Filament\Resources\ExperienceAddons\Pages\ListExperienceAddons;
use App\Filament\Resources\ExperienceAddons\Schemas\ExperienceAddonForm;
use App\Filament\Resources\ExperienceAddons\Tables\ExperienceAddonsTable;
use App\Filament\Concerns\ChecksStaffPermission;
use App\Models\ExperienceAddon;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ExperienceAddonResource extends Resource
{
    use ChecksStaffPermission;

    protected static string|array|null $staffPermission = 'experiences.addons';

    protected static ?string $model = ExperienceAddon::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlusCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Experiences';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Add-ons';

    public static function form(Schema $schema): Schema
    {
        return ExperienceAddonForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExperienceAddonsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExperienceAddons::route('/'),
            'create' => CreateExperienceAddon::route('/create'),
            'edit' => EditExperienceAddon::route('/{record}/edit'),
        ];
    }
}
