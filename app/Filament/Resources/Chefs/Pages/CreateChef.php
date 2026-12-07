<?php

namespace App\Filament\Resources\Chefs\Pages;

use App\Filament\Resources\Chefs\ChefResource;
use App\Services\Staff\ChefAccountLinker;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateChef extends CreateRecord
{
    protected static string $resource = ChefResource::class;

    protected function afterCreate(): void
    {
        try {
            app(ChefAccountLinker::class)->syncStaffAccount($this->record);
            $this->record->refresh();
        } catch (ValidationException $exception) {
            throw $exception;
        }
    }
}
