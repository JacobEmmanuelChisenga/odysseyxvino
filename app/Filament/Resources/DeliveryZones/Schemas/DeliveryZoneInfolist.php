<?php

namespace App\Filament\Resources\DeliveryZones\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeliveryZoneInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('name'),
                TextEntry::make('warehouse.name')->label('Branch')->placeholder('—'),
                TextEntry::make('min_radius_km')->label('Min km')->placeholder('—'),
                TextEntry::make('max_radius_km')->label('Max km')->placeholder('—'),
                TextEntry::make('delivery_fee')->money('ZMW'),
                IconEntry::make('status')->label('Active')->boolean(),
            ]),
        ]);
    }
}
