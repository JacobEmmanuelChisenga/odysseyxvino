<?php

namespace App\Filament\Resources\ChatMutes\Pages;

use App\Filament\Resources\ChatMutes\ChatMuteResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewChatMute extends ViewRecord
{
    protected static string $resource = ChatMuteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
