<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order fulfilment')
                    ->description('Update fulfilment and payment status for this order.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('order_number')
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('order_status')
                            ->label('Order status')
                            ->options([
                                'pending' => 'Pending',
                                'confirmed' => 'Confirmed',
                                'processing' => 'Processing',
                                'packed' => 'Packed',
                                'dispatched' => 'Out for delivery',
                                'delivered' => 'Delivered',
                                'cancelled' => 'Cancelled',
                            ])
                            ->required()
                            ->native(false),
                        Select::make('payment_status')
                            ->label('Payment status')
                            ->options([
                                'pending' => 'Pending',
                                'paid' => 'Paid',
                                'failed' => 'Failed',
                                'refunded' => 'Refunded',
                            ])
                            ->required()
                            ->native(false)
                            ->helperText('Normally set by MoMo webhook. Override only when needed.'),
                        Textarea::make('delivery_address')
                            ->rows(3)
                            ->columnSpanFull()
                            ->disabled()
                            ->dehydrated(false),
                    ]),

                Section::make('Totals (ZMW)')
                    ->columns(3)
                    ->schema([
                        TextInput::make('subtotal')->prefix('K')->disabled()->dehydrated(false),
                        TextInput::make('discount')->prefix('K')->disabled()->dehydrated(false),
                        TextInput::make('delivery_fee')->prefix('K')->disabled()->dehydrated(false),
                        TextInput::make('vat_amount')->label('VAT')->prefix('K')->disabled()->dehydrated(false),
                        TextInput::make('total_amount')->label('Total')->prefix('K')->disabled()->dehydrated(false),
                    ]),
            ]);
    }
}
