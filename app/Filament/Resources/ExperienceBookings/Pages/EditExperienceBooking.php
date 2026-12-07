<?php

namespace App\Filament\Resources\ExperienceBookings\Pages;

use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use App\Services\Experiences\ExperienceBookingService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditExperienceBooking extends EditRecord
{
    protected static string $resource = ExperienceBookingResource::class;

    protected ?int $pendingChefId = null;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingChefId = array_key_exists('chef_id', $data)
            ? ($data['chef_id'] !== null && $data['chef_id'] !== '' ? (int) $data['chef_id'] : null)
            : $this->record->chef_id;

        // Chef assignment is applied via service after save (availability + status rules).
        unset($data['chef_id']);

        return $data;
    }

    protected function afterSave(): void
    {
        try {
            app(ExperienceBookingService::class)->assignChef(
                $this->record->fresh(),
                $this->pendingChefId,
            );
        } catch (ValidationException $exception) {
            $this->record->refresh();

            throw $exception;
        }

        $this->record->refresh();
    }
}
