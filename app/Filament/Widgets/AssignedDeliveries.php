<?php

namespace App\Filament\Widgets;

use App\Filament\Driver\Resources\Deliveries\MyDeliveryResource;
use App\Models\Delivery;
use App\Support\AdminAccess;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class AssignedDeliveries extends TableWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'My deliveries';

    public static function canView(): bool
    {
        return AdminAccess::can('operations.deliveries.own')
            && ! AdminAccess::can('operations.deliveries');
    }

    public function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->query(
                MyDeliveryResource::getEloquentQuery()
                    ->whereIn('status', ['pending', 'assigned', 'picked_up', 'in_transit', 'out_for_delivery'])
                    ->limit(10)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('order.order_number')
                    ->label('Order')
                    ->weight('bold'),
                TextColumn::make('order.user.name')
                    ->label('Customer'),
                TextColumn::make('delivery_address')
                    ->label('Address')
                    ->placeholder(fn (Delivery $record): string => (string) ($record->order?->delivery_address ?? '—'))
                    ->limit(40),
                TextColumn::make('status')
                    ->badge(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('View')
                    ->url(fn (Delivery $record): string => MyDeliveryResource::getUrl('view', ['record' => $record])),
            ])
            ->headerActions([
                Action::make('viewAll')
                    ->label('All assigned')
                    ->url(fn (): string => MyDeliveryResource::getUrl('index')),
            ]);
    }
}
