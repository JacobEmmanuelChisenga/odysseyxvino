<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use App\Models\ExperienceBooking;
use App\Support\AdminAccess;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UnassignedChefBookings extends TableWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Needs chef assignment';

    public static function canView(): bool
    {
        return AdminAccess::can('experiences.bookings');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ExperienceBooking::query()
                    ->with(['user', 'package'])
                    ->where('assignment_status', 'awaiting_assignment')
                    ->whereNotIn('status', ['cancelled', 'completed'])
                    ->latest('id')
                    ->limit(8)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('booking_number')->label('Booking')->weight('bold'),
                TextColumn::make('package_name_snapshot')->label('Package')->limit(28),
                TextColumn::make('user.name')->label('Customer'),
                TextColumn::make('booking_date')->date('d M Y')->placeholder('—'),
                TextColumn::make('guests')->badge(),
                TextColumn::make('payment_status')->badge(),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                Action::make('assign')
                    ->label('Assign chef')
                    ->url(fn (ExperienceBooking $record): string => ExperienceBookingResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
