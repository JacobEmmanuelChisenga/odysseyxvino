<?php

namespace App\Filament\Resources\ExperienceBookings\Pages;

use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewExperienceBooking extends ViewRecord
{
    protected static string $resource = ExperienceBookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
