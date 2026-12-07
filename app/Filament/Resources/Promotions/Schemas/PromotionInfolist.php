<?php

namespace App\Filament\Resources\Promotions\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PromotionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('name'),
                TextEntry::make('type')->badge(),
                TextEntry::make('value'),
                TextEntry::make('start_date')->date(),
                TextEntry::make('end_date')->date(),
                IconEntry::make('status')->label('Active')->boolean(),
            ]),
            Section::make('Products')->schema([
                RepeatableEntry::make('products')->schema([
                    TextEntry::make('wine.name')->label('Wine'),
                ])->columnSpanFull(),
            ]),
        ]);
    }
}
