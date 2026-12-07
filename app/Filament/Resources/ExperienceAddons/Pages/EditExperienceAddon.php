<?php

namespace App\Filament\Resources\ExperienceAddons\Pages;

use App\Filament\Resources\ExperienceAddons\ExperienceAddonResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditExperienceAddon extends EditRecord
{
    protected static string $resource = ExperienceAddonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
