<?php

namespace App\Filament\Chef\Resources\Bookings;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MyBookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Booking')
                ->columns(2)
                ->schema([
                    TextEntry::make('package_name_snapshot')->label('Experience'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('booking_date')->date()->placeholder('—'),
                    TextEntry::make('start_time')->label('Time')->placeholder('—'),
                    TextEntry::make('guests')->label('Guests'),
                    TextEntry::make('user.name')->label('Customer'),
                    TextEntry::make('address.formatted_address')
                        ->label('Location')
                        ->placeholder(fn ($record): string => (string) ($record->location_notes ?? '—'))
                        ->columnSpanFull(),
                    TextEntry::make('menu.name')->label('Menu')->placeholder('—'),
                    TextEntry::make('assignment_status')->label('Assignment')->badge()->placeholder('—'),
                    TextEntry::make('customer_notes')
                        ->label('Special requests')
                        ->placeholder('—')
                        ->columnSpanFull(),
                ]),
            Section::make('Add-ons')->schema([
                RepeatableEntry::make('addons')->schema([
                    TextEntry::make('name_snapshot'),
                    TextEntry::make('quantity'),
                ]),
            ]),
        ]);
    }
}
