<?php

namespace App\Filament\Resources\Countries\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CountryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Country')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('code')->badge(),
                        TextEntry::make('regions_count')
                            ->state(fn ($record) => $record->regions()->count())
                            ->label('Regions'),
                        TextEntry::make('brands_count')
                            ->state(fn ($record) => $record->brands()->count())
                            ->label('Brands'),
                    ]),
            ]);
    }
}
