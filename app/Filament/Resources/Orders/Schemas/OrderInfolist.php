<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Support\Currency;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('order_number')
                            ->label('Order #')
                            ->weight(FontWeight::Bold)
                            ->copyable()
                            ->size(TextSize::Large),
                        TextEntry::make('order_status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'pending' => 'gray',
                                'confirmed', 'processing', 'packed' => 'info',
                                'dispatched' => 'warning',
                                'delivered' => 'success',
                                'cancelled' => 'danger',
                                default => 'gray',
                            }),
                        TextEntry::make('payment_status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'paid' => 'success',
                                'pending' => 'warning',
                                'failed' => 'danger',
                                'refunded' => 'gray',
                                default => 'gray',
                            }),
                        TextEntry::make('warehouse.name')->label('Dispatch branch')->placeholder('—'),
                        TextEntry::make('user.name')->label('Customer'),
                        TextEntry::make('user.phone')->label('Phone')->copyable(),
                        TextEntry::make('created_at')->dateTime()->label('Placed at'),
                        TextEntry::make('delivery_address')
                            ->label('Delivery address')
                            ->columnSpanFull(),
                    ]),

                Section::make('Totals (ZMW)')
                    ->columns(5)
                    ->schema([
                        TextEntry::make('subtotal')->money('ZMW'),
                        TextEntry::make('discount')->money('ZMW'),
                        TextEntry::make('delivery_fee')->money('ZMW'),
                        TextEntry::make('vat_amount')->label('VAT')->money('ZMW'),
                        TextEntry::make('total_amount')->label('Total')->money('ZMW')->weight(FontWeight::Bold),
                    ]),

                Section::make('Line items')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->schema([
                                TextEntry::make('wineVariant.wine.name')->label('Wine'),
                                TextEntry::make('wineVariant.sku')->label('SKU'),
                                TextEntry::make('quantity'),
                                TextEntry::make('unit_price')->money('ZMW'),
                                TextEntry::make('subtotal')->money('ZMW'),
                            ])
                            ->columns(5),
                    ]),

                Section::make('Payments')
                    ->schema([
                        RepeatableEntry::make('payments')
                            ->schema([
                                TextEntry::make('payment_method')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'mtn_momo' => 'MTN MoMo',
                                        'airtel_money' => 'Airtel Money',
                                        default => ucfirst(str_replace('_', ' ', $state)),
                                    }),
                                TextEntry::make('status')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'successful' => 'success',
                                        'pending' => 'warning',
                                        'failed' => 'danger',
                                        default => 'gray',
                                    }),
                                TextEntry::make('amount')
                                    ->label('Amount (ZMW)')
                                    ->formatStateUsing(fn ($state): string => Currency::format($state)),
                                TextEntry::make('phone'),
                                TextEntry::make('transaction_reference')->label('Reference')->copyable(),
                                TextEntry::make('provider_status')->label('Provider'),
                                TextEntry::make('paid_at')->dateTime(),
                            ])
                            ->columns(3),
                    ]),
            ]);
    }
}
