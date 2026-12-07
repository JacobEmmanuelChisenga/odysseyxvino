<?php

namespace App\Filament\Chef\Resources\Bookings\Pages;

use App\Filament\Chef\Resources\Bookings\MyBookingResource;
use Filament\Resources\Pages\ListRecords;

class ListMyBookings extends ListRecords
{
    protected static string $resource = MyBookingResource::class;

    protected static ?string $title = 'My experiences';
}
