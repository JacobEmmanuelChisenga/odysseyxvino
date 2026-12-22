<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Support\AdminAccess;
use App\Support\Currency;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestPayments extends TableWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Latest payments';

    public static function canView(): bool
    {
        return AdminAccess::can('sales.payments');
    }

    public function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->query(
                Payment::query()
                    ->with(['user', 'order', 'experienceBooking'])
                    ->latest('id')
                    ->limit(10)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('transaction_reference')->label('Reference')->weight('bold')->limit(18),
                TextColumn::make('user.name')->label('Customer')->placeholder('—'),
                TextColumn::make('amount')
                    ->label('Amount (ZMW)')
                    ->formatStateUsing(fn ($state): string => Currency::format($state)),
                TextColumn::make('payment_method')->badge()->label('Method'),
                TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'successful' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        'refunded' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->since(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (Payment $record): string => PaymentResource::getUrl('view', ['record' => $record])),
            ])
            ->headerActions([
                Action::make('viewAll')
                    ->label('All payments')
                    ->url(PaymentResource::getUrl('index')),
            ]);
    }
}
