<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use App\Models\ExperienceBooking;
use App\Support\AdminAccess;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingBookings extends TableWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = [
        'md' => 2,
        'xl' => 2,
    ];

    protected static ?string $heading = 'Upcoming bookings';

    public static function canView(): bool
    {
        return AdminAccess::can('experiences.bookings');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ExperienceBooking::query()
                    ->with(['user', 'chef', 'package'])
                    ->whereDate('booking_date', '>=', today())
                    ->whereNotIn('status', ['cancelled', 'completed'])
                    ->orderBy('booking_date')
                    ->orderBy('start_time')
                    ->limit(8)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('booking_number')->label('Booking')->weight('bold'),
                TextColumn::make('package_name_snapshot')->label('Package')->limit(24),
                TextColumn::make('user.name')->label('Customer')->limit(16),
                TextColumn::make('booking_date')->date('d M Y'),
                TextColumn::make('chef.name')->label('Chef')->placeholder('Unassigned'),
                TextColumn::make('assignment_status')->badge()->label('Assignment'),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (ExperienceBooking $record): string => ExperienceBookingResource::getUrl('view', ['record' => $record])),
            ])
            ->headerActions([
                Action::make('viewAll')
                    ->label('All bookings')
                    ->url(ExperienceBookingResource::getUrl('index')),
            ]);
    }
}
