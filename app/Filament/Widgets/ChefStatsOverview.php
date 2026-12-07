<?php

namespace App\Filament\Widgets;

use App\Filament\Chef\Resources\Bookings\MyBookingResource;
use App\Models\ExperienceBooking;
use App\Support\AdminAccess;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ChefStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'My chef schedule';

    public static function canView(): bool
    {
        return AdminAccess::isChef();
    }

    protected function getStats(): array
    {
        $chefId = AdminAccess::user()?->chef?->id;

        $today = ExperienceBooking::query()
            ->where('chef_id', $chefId ?: 0)
            ->whereDate('booking_date', today())
            ->whereNotIn('status', ['cancelled'])
            ->count();

        $upcoming = ExperienceBooking::query()
            ->where('chef_id', $chefId ?: 0)
            ->whereDate('booking_date', '>', today())
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->count();

        $completed = ExperienceBooking::query()
            ->where('chef_id', $chefId ?: 0)
            ->where('status', 'completed')
            ->count();

        return [
            Stat::make('Today', (string) $today)
                ->description('Experiences today')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays, IconPosition::Before)
                ->color('primary')
                ->url(MyBookingResource::getUrl('index')),
            Stat::make('Upcoming', (string) $upcoming)
                ->description('After today')
                ->descriptionIcon(Heroicon::OutlinedClock, IconPosition::Before)
                ->color('warning')
                ->url(MyBookingResource::getUrl('index')),
            Stat::make('Completed', (string) $completed)
                ->description('All time')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle, IconPosition::Before)
                ->color('success'),
        ];
    }
}
