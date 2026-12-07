<?php

namespace App\Filament\Resources\Regions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RegionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Region')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('country.name')->label('Country'),
                        TextEntry::make('description')->columnSpanFull(),
                    ]),
            ]);
    }
}
