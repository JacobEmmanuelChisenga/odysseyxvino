<?php

namespace App\Filament\Resources\ExperienceBookings\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ExperienceBookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('booking_number')->copyable(),
                TextEntry::make('package_name_snapshot')->label('Package'),
                TextEntry::make('user.name')->label('Customer'),
                TextEntry::make('guests'),
                TextEntry::make('booking_date')->date()->placeholder('—'),
                TextEntry::make('start_time')->placeholder('—'),
                TextEntry::make('chef.name')->placeholder('Unassigned'),
                TextEntry::make('assignment_status')->badge()->label('Chef assignment'),
                TextEntry::make('menu.name')->placeholder('—'),
                TextEntry::make('subtotal')->money('ZMW'),
                TextEntry::make('addons_total')->money('ZMW'),
                TextEntry::make('total')->money('ZMW'),
                TextEntry::make('payment_status')->badge(),
                TextEntry::make('status')->badge(),
            ]),
            Section::make('Add-ons')->schema([
                RepeatableEntry::make('addons')->schema([
                    TextEntry::make('name_snapshot'),
                    TextEntry::make('quantity'),
                    TextEntry::make('price_snapshot')->money('ZMW'),
                ]),
            ]),
        ]);
    }
}
