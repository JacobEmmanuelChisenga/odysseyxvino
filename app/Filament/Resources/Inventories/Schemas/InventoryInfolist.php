<?php

namespace App\Filament\Resources\Inventories\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InventoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('warehouse.name')->label('Warehouse'),
                TextEntry::make('wineVariant.label')->label('Variant'),
                TextEntry::make('quantity')->badge(),
                TextEntry::make('updated_at')->since(),
            ]),
        ]);
    }
}
