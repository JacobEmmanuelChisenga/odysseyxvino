<?php

namespace App\Filament\Driver\Resources\Deliveries;

use App\Models\Delivery;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MyDeliveryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Delivery')
                ->columns(2)
                ->schema([
                    TextEntry::make('order.order_number')->label('Order'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('order.user.name')->label('Customer'),
                    TextEntry::make('order.user.phone')->label('Phone')->placeholder('—'),
                    TextEntry::make('delivery_address')
                        ->label('Address')
                        ->placeholder(fn (Delivery $record): string => (string) ($record->order?->delivery_address ?? '—'))
                        ->columnSpanFull(),
                    TextEntry::make('order.delivery_notes')
                        ->label('Instructions')
                        ->placeholder('—')
                        ->columnSpanFull(),
                    TextEntry::make('delivery_date')->date()->placeholder('—'),
                    TextEntry::make('deliveryTimeSlot.label')->label('Window')->placeholder('—'),
                    TextEntry::make('delivered_at')->dateTime()->placeholder('Not delivered yet'),
                ]),
        ]);
    }
}
