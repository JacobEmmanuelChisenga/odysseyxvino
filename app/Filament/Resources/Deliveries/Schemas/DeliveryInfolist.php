<?php

namespace App\Filament\Resources\Deliveries\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeliveryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('order.order_number')->label('Order'),
                TextEntry::make('order.user.name')->label('Customer'),
                TextEntry::make('deliveryDriver.user.name')->label('Driver')->placeholder('Unassigned'),
                TextEntry::make('status')->badge(),
                TextEntry::make('assigned_at')->dateTime()->placeholder('—'),
                TextEntry::make('delivered_at')->dateTime()->placeholder('—'),
                TextEntry::make('delivery_notes')->columnSpanFull()->placeholder('—'),
            ]),
        ]);
    }
}
