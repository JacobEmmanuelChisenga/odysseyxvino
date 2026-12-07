<?php

namespace App\Filament\Resources\ExperienceAddons\Pages;

use App\Filament\Resources\ExperienceAddons\ExperienceAddonResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExperienceAddons extends ListRecords
{
    protected static string $resource = ExperienceAddonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
