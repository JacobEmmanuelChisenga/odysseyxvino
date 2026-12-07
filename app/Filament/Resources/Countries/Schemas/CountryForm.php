<?php

namespace App\Filament\Resources\Countries\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CountryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Country')
                    ->description('Used by brands and wine regions.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(120),
                        TextInput::make('code')
                            ->label('ISO code')
                            ->helperText('e.g. ZA, FR, IT')
                            ->maxLength(10)
                            ->required()
                            ->unique(ignoreRecord: true),
                    ]),
            ]);
    }
}
