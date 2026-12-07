<?php

namespace App\Filament\Driver\Resources\Deliveries\Pages;

use App\Filament\Driver\Resources\Deliveries\MyDeliveryResource;
use App\Models\Delivery;
use App\Services\Operations\DriverDeliveryService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\ValidationException;

class ViewMyDelivery extends ViewRecord
{
    protected static string $resource = MyDeliveryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('call')
                ->label('Call customer')
                ->icon('heroicon-o-phone')
                ->url(fn (): ?string => $this->record->telUrl())
                ->visible(fn (): bool => filled($this->record->telUrl())),
            Action::make('navigate')
                ->label('Navigate')
                ->icon('heroicon-o-map-pin')
                ->url(fn (): ?string => $this->record->mapsUrl(), shouldOpenInNewTab: true)
                ->visible(fn (): bool => filled($this->record->mapsUrl())),
            Action::make('pickedUp')
                ->label('Picked up')
                ->color('info')
                ->visible(fn (): bool => in_array($this->status(), ['pending', 'assigned', 'confirmed', 'ready_for_delivery'], true))
                ->requiresConfirmation()
                ->modalHeading('Mark as picked up?')
                ->modalDescription('Confirm you have collected this order from the store.')
                ->action(fn () => $this->advance('markPickedUp')),
            Action::make('outForDelivery')
                ->label('Out for delivery')
                ->color('warning')
                ->visible(fn (): bool => $this->status() === 'picked_up')
                ->requiresConfirmation()
                ->modalHeading('Heading out?')
                ->modalDescription('Confirm this order is on the way to the customer.')
                ->action(fn () => $this->advance('markOutForDelivery')),
            Action::make('delivered')
                ->label('Delivered')
                ->color('success')
                ->visible(fn (): bool => in_array($this->status(), ['picked_up', 'out_for_delivery', 'in_transit'], true))
                ->requiresConfirmation()
                ->modalHeading('Mark as delivered?')
                ->modalDescription('Confirm the customer has received this order. This completes the delivery.')
                ->action(fn () => $this->advance('markDelivered')),
        ];
    }

    private function status(): string
    {
        /** @var Delivery $delivery */
        $delivery = $this->record;

        return (string) $delivery->status;
    }

    private function advance(string $method): void
    {
        try {
            app(DriverDeliveryService::class)->{$method}($this->record);
            $this->record->refresh();
            $this->refreshFormData(['status', 'picked_up_at', 'out_for_delivery_at', 'delivered_at']);

            Notification::make()
                ->title($this->status() === 'delivered' ? 'Delivery completed' : 'Delivery updated')
                ->success()
                ->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title(collect($exception->errors())->flatten()->first() ?: 'Could not update delivery')
                ->danger()
                ->send();
        }
    }
}
