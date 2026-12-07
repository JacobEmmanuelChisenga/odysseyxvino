<?php

namespace App\Filament\Resources\ExperienceBookings\Schemas;

use App\Models\Chef;
use App\Models\ExperienceBooking;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ExperienceBookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('No chef on this package')
                ->description('Chef assignment does not apply to this booking.')
                ->schema([
                    Placeholder::make('chef_not_required_notice')
                        ->label('Why you cannot assign a chef')
                        ->content(
                            'This booking’s package does not require a chef (e.g. Wine Discovery Box). '
                            .'The system will not keep a chef on this booking when you save. '
                            .'For chef assignment, use bookings for packages such as private dining or chef experiences.',
                        ),
                ])
                ->visible(
                    fn (?ExperienceBooking $record): bool => (bool) ($record && ! $record->package?->requires_chef),
                ),
            Section::make('Chef assignment')
                ->description('Customers do not pick chefs. Assign a chef here when the package includes one.')
                ->visible(
                    fn (?ExperienceBooking $record): bool => (bool) ($record?->package?->requires_chef ?? true),
                )
                ->schema([
                    Select::make('chef_id')
                        ->label('Assigned chef')
                        ->options(
                            fn () => Chef::query()
                                ->where('status', 'available')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                        )
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->helperText('Leave empty to keep the booking awaiting assignment.'),
                    Select::make('assignment_status')
                        ->label('Assignment status')
                        ->options([
                            'not_required' => 'Not required',
                            'awaiting_assignment' => 'Awaiting assignment',
                            'assigned' => 'Assigned',
                            'accepted' => 'Accepted by chef',
                            'declined' => 'Declined by chef',
                        ])
                        ->disabled()
                        ->dehydrated(false),
                ]),
            Section::make('Manage booking')->schema([
                Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'awaiting_chef' => 'Awaiting chef',
                        'confirmed' => 'Confirmed',
                        'preparing' => 'Preparing',
                        'on_the_way' => 'On the way',
                        'arrived' => 'Arrived',
                        'in_progress' => 'In progress',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ])
                    ->required(),
                Select::make('payment_status')
                    ->options([
                        'pending' => 'Pending',
                        'paid' => 'Paid',
                        'failed' => 'Failed',
                        'refunded' => 'Refunded',
                    ])
                    ->required(),
            ]),
        ]);
    }
}
