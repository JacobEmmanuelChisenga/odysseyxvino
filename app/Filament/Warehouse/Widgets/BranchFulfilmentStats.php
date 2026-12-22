<?php

namespace App\Filament\Warehouse\Widgets;

use App\Filament\Warehouse\Resources\BranchOrders\BranchOrderResource;
use App\Models\Warehouse;
use App\Services\Dispatch\BranchOrderService;
use App\Support\AdminAccess;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BranchFulfilmentStats extends StatsOverviewWidget
{
    protected static ?int $sort = -1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '10s';

    public static function canView(): bool
    {
        return AdminAccess::normalizedRole() === 'warehouse';
    }

    protected function getHeading(): ?string
    {
        $user = AdminAccess::user();
        if (! $user) {
            return 'Branch orders';
        }

        $ids = app(BranchOrderService::class)->assignedWarehouseIds($user);
        if ($ids && $ids->count() === 1) {
            $name = Warehouse::query()->whereKey($ids->first())->value('name');

            return $name ? $name.' · branch orders' : 'Branch orders';
        }

        return 'Branch orders';
    }

    protected function getDescription(): ?string
    {
        return 'Orders allocated to your warehouse.';
    }

    protected function getStats(): array
    {
        $user = AdminAccess::user();
        $base = $user
            ? app(BranchOrderService::class)->queryFor($user)
            : null;

        $count = function (callable $filter) use ($base): string {
            if (! $base) {
                return '0';
            }

            return (string) $filter(clone $base)->count();
        };

        return [
            Stat::make('New orders', $count(fn ($query) => $query->where('order_status', 'pending')->where('payment_status', 'paid')))
                ->description('Paid and waiting')
                ->color('warning')
                ->url(BranchOrderResource::getUrl('index')),
            Stat::make('Processing', $count(fn ($query) => $query->whereIn('order_status', ['confirmed', 'processing'])))
                ->description('Confirmed or being prepared')
                ->color('info')
                ->url(BranchOrderResource::getUrl('index')),
            Stat::make('Ready', $count(fn ($query) => $query->where('order_status', 'packed')))
                ->description('Packed, waiting to dispatch')
                ->color('success')
                ->url(BranchOrderResource::getUrl('index')),
        ];
    }
}
