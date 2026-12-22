<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Deliveries\DeliveryResource;
use App\Models\Delivery;
use App\Support\AdminAccess;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class OpenDeliveriesWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Open deliveries';

    public static function canView(): bool
    {
        return AdminAccess::can('operations.deliveries');
    }

    public function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->query(
                Delivery::query()
                    ->with(['order.user', 'deliveryDriver.user'])
                    ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready_for_delivery', 'assigned', 'picked_up', 'in_transit', 'out_for_delivery'])
                    ->latest('id')
                    ->limit(10)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('order.order_number')->label('Order')->weight('bold'),
                TextColumn::make('order.user.name')->label('Customer')->placeholder('—'),
                TextColumn::make('deliveryDriver.user.name')->label('Driver')->placeholder('Unassigned'),
                TextColumn::make('status')->badge(),
                TextColumn::make('updated_at')->since()->label('Updated'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (Delivery $record): string => DeliveryResource::getUrl('view', ['record' => $record])),
            ])
            ->headerActions([
                Action::make('viewAll')
                    ->label('All deliveries')
                    ->url(DeliveryResource::getUrl('index')),
            ]);
    }
}
