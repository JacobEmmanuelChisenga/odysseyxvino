<?php

namespace App\Filament\Driver\Concerns;

use App\Filament\Driver\Resources\Deliveries\MyDeliveryResource;
use App\Models\Delivery;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

trait ConfiguresDriverDeliveryTable
{
    protected function driverDeliveryTable(Table $table, $query): Table
    {
        return $table
            ->query($query)
            ->poll('10s')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label('Order')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('order.user.name')
                    ->label('Customer')
                    ->description(fn (Delivery $record): ?string => $record->customerPhone()),
                TextColumn::make('delivery_address')
                    ->label('Address')
                    ->formatStateUsing(fn (?string $state, Delivery $record): string => $record->displayAddress() ?: '—')
                    ->limit(36)
                    ->wrap(),
                TextColumn::make('deliveryTimeSlot.label')
                    ->label('Window')
                    ->placeholder('—'),
                TextColumn::make('delivery_date')
                    ->label('Date')
                    ->date('d M')
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'assigned', 'picked_up' => 'info',
                        'out_for_delivery', 'in_transit' => 'warning',
                        'delivered' => 'success',
                        'failed', 'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->recordUrl(fn (Delivery $record): string => MyDeliveryResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                Action::make('open')
                    ->label('View')
                    ->url(fn (Delivery $record): string => MyDeliveryResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated([10, 25])
            ->emptyStateHeading('No deliveries here');
    }
}
