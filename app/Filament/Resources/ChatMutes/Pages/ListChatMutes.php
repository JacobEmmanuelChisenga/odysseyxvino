<?php

namespace App\Filament\Resources\ChatMutes\Pages;

use App\Filament\Resources\ChatMutes\ChatMuteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListChatMutes extends ListRecords
{
    protected static string $resource = ChatMuteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
