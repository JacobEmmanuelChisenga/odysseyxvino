<?php

namespace App\Filament\Chef\Resources\Bookings\Pages;

use App\Filament\Chef\Resources\Bookings\MyBookingResource;
use App\Models\ExperienceBooking;
use App\Services\Experiences\ChefBookingService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\ValidationException;

class ViewMyBooking extends ViewRecord
{
    protected static string $resource = MyBookingResource::class;

    protected function getHeaderActions(): array
    {
        /** @var ExperienceBooking $booking */
        $booking = $this->record;

        return [
            Action::make('accept')
                ->label('Accept')
                ->color('success')
                ->visible(fn (): bool => in_array($booking->status, ['pending', 'paid', 'awaiting_chef'], true)
                    && $booking->assignment_status !== 'accepted')
                ->requiresConfirmation()
                ->action(fn () => $this->advance('accept')),
            Action::make('decline')
                ->label('Decline')
                ->color('danger')
                ->visible(fn (): bool => in_array($booking->status, ['pending', 'paid', 'awaiting_chef', 'confirmed'], true)
                    && $booking->status !== 'cancelled')
                ->requiresConfirmation()
                ->action(fn () => $this->advance('decline')),
            Action::make('preparing')
                ->label('Preparing')
                ->visible(fn (): bool => $booking->status === 'confirmed')
                ->action(fn () => $this->advance('markPreparing')),
            Action::make('onTheWay')
                ->label('On the way')
                ->visible(fn (): bool => $booking->status === 'preparing')
                ->action(fn () => $this->advance('markOnTheWay')),
            Action::make('arrived')
                ->label('Arrived')
                ->visible(fn (): bool => $booking->status === 'on_the_way')
                ->action(fn () => $this->advance('markArrived')),
            Action::make('started')
                ->label('Experience started')
                ->visible(fn (): bool => $booking->status === 'arrived')
                ->action(fn () => $this->advance('markStarted')),
            Action::make('completed')
                ->label('Completed')
                ->color('success')
                ->visible(fn (): bool => $booking->status === 'in_progress')
                ->action(fn () => $this->advance('markCompleted')),
        ];
    }

    private function advance(string $method): void
    {
        try {
            app(ChefBookingService::class)->{$method}($this->record);
            $this->record->refresh();
            Notification::make()->title('Booking updated')->success()->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title(collect($exception->errors())->flatten()->first() ?: 'Could not update booking')
                ->danger()
                ->send();
        }
    }
}
