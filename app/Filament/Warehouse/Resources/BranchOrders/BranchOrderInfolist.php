<?php

namespace App\Filament\Warehouse\Resources\BranchOrders;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BranchOrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Order')
                ->columns(3)
                ->schema([
                    TextEntry::make('order_number')->label('Order'),
                    TextEntry::make('order_status')->badge(),
                    TextEntry::make('payment_status')->badge(),
                    TextEntry::make('warehouse.name')->label('Branch')->placeholder('—'),
                    TextEntry::make('user.name')->label('Customer'),
                    TextEntry::make('user.phone')->label('Phone')->placeholder('—'),
                    TextEntry::make('delivery_address')->label('Delivery address')->columnSpanFull(),
                    TextEntry::make('delivery_notes')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('total_amount')->money('ZMW'),
                    TextEntry::make('delivery_fee')->money('ZMW'),
                ]),
            Section::make('Products')
                ->schema([
                    RepeatableEntry::make('items')
                        ->schema([
                            TextEntry::make('wineVariant.wine.name')->label('Wine'),
                            TextEntry::make('quantity'),
                            TextEntry::make('subtotal')->money('ZMW'),
                        ])
                        ->columns(3),
                ]),
            Section::make('Activity')
                ->schema([
                    RepeatableEntry::make('statusEvents')
                        ->schema([
                            TextEntry::make('from_status')->placeholder('—'),
                            TextEntry::make('to_status'),
                            TextEntry::make('user.name')->label('By')->placeholder('—'),
                            TextEntry::make('created_at')->dateTime(),
                        ])
                        ->columns(4),
                ]),
        ]);
    }
}
