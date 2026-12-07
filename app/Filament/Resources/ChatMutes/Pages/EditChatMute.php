<?php

namespace App\Filament\Resources\ChatMutes\Pages;

use App\Filament\Resources\ChatMutes\ChatMuteResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditChatMute extends EditRecord
{
    protected static string $resource = ChatMuteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
