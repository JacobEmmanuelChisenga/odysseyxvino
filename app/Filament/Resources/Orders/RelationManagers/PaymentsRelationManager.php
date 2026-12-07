<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Support\Currency;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Payments';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('payment_method')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'mtn_momo' => 'MTN MoMo',
                        'airtel_money' => 'Airtel Money',
                        default => ucfirst(str_replace('_', ' ', $state)),
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'successful' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('amount')
                    ->label('Amount (ZMW)')
                    ->formatStateUsing(fn ($state): string => Currency::format($state)),
                TextColumn::make('currency')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')
                    ->placeholder('—'),
                TextColumn::make('transaction_reference')
                    ->label('Reference')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('provider_status')
                    ->label('Provider')
                    ->placeholder('—'),
                TextColumn::make('paid_at')
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->since()
                    ->label('Created'),
            ])
            ->defaultSort('id', 'desc')
            ->paginated(false)
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
