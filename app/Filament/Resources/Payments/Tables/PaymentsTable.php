<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Services\Payments\PaymentRefundService;
use App\Support\Currency;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->columns([
                TextColumn::make('transaction_reference')
                    ->label('Reference')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('order.order_number')
                    ->label('Order')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Customer')
                    ->placeholder('—')
                    ->description(fn ($record) => $record->phone),
                TextColumn::make('amount')
                    ->label('Amount (ZMW)')
                    ->formatStateUsing(fn ($state): string => Currency::format($state))
                    ->sortable(),
                TextColumn::make('provider')->badge()->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'successful' => 'success',
                        'failed' => 'danger',
                        'refunded' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'successful' => 'Successful',
                    'failed' => 'Failed',
                    'refunded' => 'Refunded',
                ]),
                SelectFilter::make('provider')->options([
                    'mtn' => 'MTN',
                    'airtel' => 'Airtel',
                    'mock' => 'Mock',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('refund')
                    ->visible(fn ($record) => $record->status === 'successful')
                    ->color('danger')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->requiresConfirmation()
                    ->modalHeading('Refund payment')
                    ->form([
                        Textarea::make('reason')
                            ->required()
                            ->rows(3)
                            ->maxLength(255),
                        Toggle::make('mock')
                            ->label('Mock refund (no live MoMo call)')
                            ->default(true)
                            ->helperText('Keep on while sandbox/mocking. Turn off only when a live MoMo refund API is wired.'),
                    ])
                    ->action(function ($record, array $data, PaymentRefundService $refunds): void {
                        $refunds->refund($record, $data['reason'], (bool) ($data['mock'] ?? true));

                        Notification::make()
                            ->title('Payment refunded')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
