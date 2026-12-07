<?php

namespace App\Filament\Resources\Brands\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BrandInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Brand')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('country.name')->label('Country'),
                        IconEntry::make('status')->label('Active')->boolean(),
                        ImageEntry::make('logo')->disk('public')->columnSpanFull(),
                        TextEntry::make('description')->columnSpanFull(),
                    ]),
            ]);
    }
}
