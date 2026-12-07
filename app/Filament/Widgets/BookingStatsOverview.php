<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use App\Models\Chef;
use App\Models\ExperienceBooking;
use App\Models\Package;
use App\Support\AdminAccess;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BookingStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Experiences overview';

    protected ?string $description = 'Bookings and chef assignment at a glance.';

    public static function canView(): bool
    {
        return AdminAccess::can('experiences.bookings');
    }

    protected function getStats(): array
    {
        $today = ExperienceBooking::query()->whereDate('booking_date', today())->count();
        $awaitingChef = ExperienceBooking::query()
            ->where('assignment_status', 'awaiting_assignment')
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->count();
        $upcoming = ExperienceBooking::query()
            ->whereDate('booking_date', '>=', today())
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->count();
        $activePackages = Package::query()->where('status', 'active')->count();
        $availableChefs = Chef::query()->where('status', 'available')->count();

        return [
            Stat::make('Today', (string) $today)
                ->description("{$upcoming} upcoming")
                ->descriptionIcon(Heroicon::OutlinedCalendarDays, IconPosition::Before)
                ->color('primary')
                ->url(ExperienceBookingResource::getUrl('index')),
            Stat::make('Awaiting chef', (string) $awaitingChef)
                ->description('Need owner assignment')
                ->descriptionIcon(Heroicon::OutlinedUserPlus, IconPosition::Before)
                ->color($awaitingChef > 0 ? 'warning' : 'success')
                ->url(ExperienceBookingResource::getUrl('index')),
            Stat::make('Live packages', (string) $activePackages)
                ->description("{$availableChefs} chefs available")
                ->descriptionIcon(Heroicon::OutlinedSparkles, IconPosition::Before)
                ->color('success'),
        ];
    }
}
