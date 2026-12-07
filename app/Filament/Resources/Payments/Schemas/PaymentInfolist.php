<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Support\Currency;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Payment')
                ->columns(2)
                ->schema([
                    TextEntry::make('transaction_reference')->label('Reference')->copyable(),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('amount')
                        ->label('Amount (ZMW)')
                        ->formatStateUsing(fn ($state): string => Currency::format($state)),
                    TextEntry::make('currency')
                        ->formatStateUsing(fn (): string => Currency::code()),
                    TextEntry::make('provider')->badge(),
                    TextEntry::make('payment_method')->placeholder('—'),
                    TextEntry::make('phone')->placeholder('—'),
                    TextEntry::make('provider_status')->placeholder('—'),
                    TextEntry::make('order.order_number')->label('Order')->placeholder('—'),
                    TextEntry::make('user.name')->label('Customer')->placeholder('—'),
                    TextEntry::make('paid_at')->dateTime()->placeholder('—'),
                    TextEntry::make('failed_at')->dateTime()->placeholder('—'),
                    TextEntry::make('refunded_at')->dateTime()->placeholder('—'),
                    TextEntry::make('refund_reason')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('payer_message')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('external_id')->placeholder('—')->copyable(),
                    TextEntry::make('created_at')->since(),
                ]),
        ]);
    }
}
