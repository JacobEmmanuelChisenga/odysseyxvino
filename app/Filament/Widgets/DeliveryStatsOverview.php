<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Deliveries\DeliveryResource;
use App\Models\Delivery;
use App\Models\DeliveryDriver;
use App\Support\AdminAccess;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DeliveryStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '10s';

    protected ?string $heading = 'Deliveries overview';

    protected ?string $description = 'Fulfilment and driver capacity.';

    public static function canView(): bool
    {
        return AdminAccess::can('operations.deliveries');
    }

    protected function getStats(): array
    {
        $open = Delivery::query()
            ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready_for_delivery', 'assigned', 'picked_up', 'in_transit', 'out_for_delivery'])
            ->count();
        $unassigned = Delivery::query()
            ->whereNull('delivery_driver_id')
            ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready_for_delivery'])
            ->count();
        $outForDelivery = Delivery::query()
            ->whereIn('status', ['picked_up', 'in_transit', 'out_for_delivery', 'assigned'])
            ->count();
        $availableDrivers = DeliveryDriver::query()->where('status', 'available')->count();

        return [
            Stat::make('Open deliveries', (string) $open)
                ->description("{$outForDelivery} on the road")
                ->descriptionIcon(Heroicon::OutlinedTruck, IconPosition::Before)
                ->color('primary')
                ->url(DeliveryResource::getUrl('index')),
            Stat::make('Unassigned', (string) $unassigned)
                ->description('Waiting for a driver')
                ->descriptionIcon(Heroicon::OutlinedUserPlus, IconPosition::Before)
                ->color($unassigned > 0 ? 'warning' : 'success')
                ->url(DeliveryResource::getUrl('index')),
            Stat::make('Drivers available', (string) $availableDrivers)
                ->description('Ready for assignment')
                ->descriptionIcon(Heroicon::OutlinedMapPin, IconPosition::Before)
                ->color('success'),
        ];
    }
}
