<?php

namespace App\Filament\Chef\Resources\Bookings;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MyBookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('package_name_snapshot')
                    ->label('Experience')
                    ->weight('bold'),
                TextColumn::make('booking_date')
                    ->date('d M Y'),
                TextColumn::make('start_time')
                    ->label('Time'),
                TextColumn::make('guests'),
                TextColumn::make('user.name')
                    ->label('Customer'),
                TextColumn::make('status')
                    ->badge(),
            ])
            ->recordActions([
                ViewAction::make()->label('View booking'),
            ])
            ->emptyStateHeading('No experiences assigned');
    }
}
