<?php

namespace App\Filament\Resources\Deliveries\Pages;

use App\Filament\Resources\Deliveries\DeliveryResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditDelivery extends EditRecord
{
    protected static string $resource = DeliveryResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (filled($data['delivery_driver_id'] ?? null)) {
            $data['assigned_at'] ??= now();

            if (in_array($data['status'] ?? 'pending', ['pending', ''], true)) {
                $data['status'] = 'assigned';
            }
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
