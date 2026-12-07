<?php

namespace App\Filament\Resources\ExperienceBookings\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ExperienceBookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_number')->searchable()->weight('bold')->copyable(),
                TextColumn::make('package_name_snapshot')->label('Package')->limit(30),
                TextColumn::make('user.name')->label('Customer'),
                TextColumn::make('chef.name')->label('Chef')->placeholder('Unassigned')->toggleable(),
                TextColumn::make('assignment_status')->label('Assignment')->badge()->toggleable(),
                TextColumn::make('guests')->badge(),
                TextColumn::make('booking_date')->date()->placeholder('—'),
                TextColumn::make('total')->money('ZMW'),
                TextColumn::make('payment_status')->badge(),
                TextColumn::make('status')->badge(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'awaiting_chef' => 'Awaiting chef',
                    'confirmed' => 'Confirmed',
                    'completed' => 'Completed',
                    'cancelled' => 'Cancelled',
                ]),
                SelectFilter::make('assignment_status')->label('Chef assignment')->options([
                    'awaiting_assignment' => 'Awaiting assignment',
                    'assigned' => 'Assigned',
                    'accepted' => 'Accepted',
                    'declined' => 'Declined',
                    'not_required' => 'Not required',
                ]),
                SelectFilter::make('payment_status')->options([
                    'pending' => 'Pending',
                    'paid' => 'Paid',
                    'failed' => 'Failed',
                ]),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }
}
