<?php

namespace App\Filament\Widgets;

use App\Filament\Chef\Resources\Bookings\MyBookingResource;
use App\Models\ExperienceBooking;
use App\Support\AdminAccess;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class AssignedBookings extends TableWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'My experiences';

    public static function canView(): bool
    {
        return AdminAccess::can('experiences.bookings.own')
            && ! AdminAccess::can('experiences.bookings');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                MyBookingResource::getEloquentQuery()->limit(10)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('booking_number')
                    ->label('Booking')
                    ->weight('bold'),
                TextColumn::make('booking_date')
                    ->label('When')
                    ->date('d M Y'),
                TextColumn::make('start_time')
                    ->label('Time'),
                TextColumn::make('guests')
                    ->label('Guests'),
                TextColumn::make('assignment_status')
                    ->label('Assignment')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('View')
                    ->url(fn (ExperienceBooking $record): string => MyBookingResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
