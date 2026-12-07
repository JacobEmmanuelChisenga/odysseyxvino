<?php

namespace App\Filament\Resources\DeliveryDrivers\Pages;

use App\Filament\Resources\DeliveryDrivers\DeliveryDriverResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewDeliveryDriver extends ViewRecord
{
    protected static string $resource = DeliveryDriverResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
