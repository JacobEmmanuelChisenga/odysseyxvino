<?php

namespace App\Filament\Warehouse\Resources\BranchOrders;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BranchOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('user.name')
                    ->label('Customer')
                    ->description(fn ($record) => $record->user?->phone),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Products'),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('ZMW'),
                TextColumn::make('delivery_fee')
                    ->label('Delivery')
                    ->money('ZMW'),
                TextColumn::make('delivery_area')
                    ->label('Area')
                    ->placeholder(fn ($record) => $record->delivery_address)
                    ->limit(28),
                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge(),
                TextColumn::make('order_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'dispatched' => 'Dispatched',
                        default => ucfirst($state),
                    }),
            ])
            ->filters([
                SelectFilter::make('order_status')
                    ->options([
                        'pending' => 'Pending',
                        'confirmed' => 'Confirmed',
                        'processing' => 'Processing',
                        'packed' => 'Packed',
                        'dispatched' => 'Dispatched',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()->label('View details'),
                ...BranchOrderActions::make(),
            ])
            ->emptyStateHeading('No orders for this branch')
            ->emptyStateDescription('Paid orders allocated to your warehouse appear here.');
    }
}
