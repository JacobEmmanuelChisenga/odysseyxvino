<?php

namespace App\Filament\Resources\ChatMessageReports\Pages;

use App\Filament\Resources\ChatMessageReports\ChatMessageReportResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditChatMessageReport extends EditRecord
{
    protected static string $resource = ChatMessageReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
