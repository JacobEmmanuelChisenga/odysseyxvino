<?php

namespace App\Filament\Driver\Resources\Deliveries;

use App\Models\Delivery;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MyDeliveriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label('Order')
                    ->weight('bold'),
                TextColumn::make('order.user.name')
                    ->label('Customer'),
                TextColumn::make('delivery_address')
                    ->label('Area')
                    ->placeholder(fn (Delivery $record): string => (string) ($record->order?->delivery_address ?? '—'))
                    ->limit(32),
                TextColumn::make('deliveryTimeSlot.label')
                    ->label('Window')
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge(),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->emptyStateHeading('No deliveries assigned');
    }
}
