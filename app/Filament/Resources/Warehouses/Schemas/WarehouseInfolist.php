<?php

namespace App\Filament\Resources\Warehouses\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WarehouseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('name'),
                TextEntry::make('code')->placeholder('—'),
                TextEntry::make('city')->placeholder('—'),
                TextEntry::make('address')->placeholder('—')->columnSpanFull(),
                TextEntry::make('latitude')->placeholder('—'),
                TextEntry::make('longitude')->placeholder('—'),
                TextEntry::make('phone')->placeholder('—'),
                TextEntry::make('opens_at')->placeholder('—'),
                TextEntry::make('closes_at')->placeholder('—'),
                IconEntry::make('delivers')->label('Delivers')->boolean(),
                TextEntry::make('manager.name')->label('Manager')->placeholder('—'),
                IconEntry::make('status')->label('Active')->boolean(),
            ]),
        ]);
    }
}
