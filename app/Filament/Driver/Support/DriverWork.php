<?php

namespace App\Filament\Driver\Support;

use App\Filament\Driver\Resources\Deliveries\MyDeliveryResource;
use App\Support\AdminAccess;
use Illuminate\Database\Eloquent\Builder;

class DriverWork
{
    /**
     * @return list<string>
     */
    public static function activeStatuses(): array
    {
        return [
            'pending',
            'assigned',
            'confirmed',
            'preparing',
            'ready_for_delivery',
            'picked_up',
            'in_transit',
            'out_for_delivery',
        ];
    }

    /**
     * @return list<string>
     */
    public static function completedStatuses(): array
    {
        return ['delivered', 'failed', 'cancelled', 'returned'];
    }

    public static function query(): Builder
    {
        return MyDeliveryResource::getEloquentQuery();
    }

    public static function today(): Builder
    {
        return static::query()->where(function (Builder $query): void {
            $query->whereDate('delivery_date', today())
                ->orWhere(function (Builder $inner): void {
                    $inner->whereNull('delivery_date')
                        ->whereIn('status', static::activeStatuses());
                });
        });
    }

    public static function active(): Builder
    {
        return static::query()->whereIn('status', static::activeStatuses());
    }

    public static function completed(): Builder
    {
        return static::query()->whereIn('status', static::completedStatuses());
    }

    public static function driverId(): ?int
    {
        return AdminAccess::user()?->deliveryDriver?->id;
    }
}
