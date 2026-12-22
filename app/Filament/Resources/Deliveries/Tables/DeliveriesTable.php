<?php

namespace App\Filament\Resources\Deliveries\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DeliveriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label('Order')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('order.user.name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn ($record) => $record->order?->user?->phone),
                TextColumn::make('deliveryDriver.user.name')
                    ->label('Driver')
                    ->placeholder('Unassigned'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'gray',
                        'assigned', 'picked_up' => 'info',
                        'in_transit' => 'warning',
                        'delivered' => 'success',
                        'failed' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('assigned_at')->since()->placeholder('—'),
                TextColumn::make('delivered_at')->since()->placeholder('—')->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->striped()
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'assigned' => 'Assigned',
                    'picked_up' => 'Picked up',
                    'in_transit' => 'In transit',
                    'delivered' => 'Delivered',
                    'failed' => 'Failed',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }
}
