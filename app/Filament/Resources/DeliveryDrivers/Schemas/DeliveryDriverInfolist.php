<?php

namespace App\Filament\Resources\DeliveryDrivers\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeliveryDriverInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('user.name')->label('Driver'),
                TextEntry::make('user.phone')->label('Phone'),
                TextEntry::make('status')->badge(),
                TextEntry::make('vehicle_type')->placeholder('—'),
                TextEntry::make('vehicle_number')->placeholder('—'),
            ]),
        ]);
    }
}
