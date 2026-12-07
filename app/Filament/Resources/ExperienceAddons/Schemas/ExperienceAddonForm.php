<?php

namespace App\Filament\Resources\ExperienceAddons\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ExperienceAddonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120)->columnSpanFull(),
                TextInput::make('price')->numeric()->required()->minValue(0)->prefix('K'),
                Toggle::make('status')->label('Active')->default(true)->inline(false),
                Textarea::make('description')->rows(3)->columnSpanFull(),
            ]),
        ]);
    }
}
