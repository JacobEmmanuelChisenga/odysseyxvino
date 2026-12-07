<?php

namespace App\Filament\Resources\ExperienceBookings\Pages;

use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExperienceBookings extends ListRecords
{
    protected static string $resource = ExperienceBookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
