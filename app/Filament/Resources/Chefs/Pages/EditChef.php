<?php

namespace App\Filament\Resources\Chefs\Pages;

use App\Filament\Resources\Chefs\ChefResource;
use App\Services\Staff\ChefAccountLinker;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditChef extends EditRecord
{
    protected static string $resource = ChefResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        try {
            app(ChefAccountLinker::class)->syncStaffAccount($this->record);
            $this->record->refresh();
        } catch (ValidationException $exception) {
            throw $exception;
        }
    }
}
