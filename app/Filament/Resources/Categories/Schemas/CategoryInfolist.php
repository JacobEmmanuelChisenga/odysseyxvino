<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Category')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('parent.name')
                            ->label('Parent')
                            ->placeholder('Top level'),
                        IconEntry::make('status')
                            ->label('Active')
                            ->boolean(),
                        ImageEntry::make('image')
                            ->disk('public')
                            ->columnSpanFull(),
                        TextEntry::make('description')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
