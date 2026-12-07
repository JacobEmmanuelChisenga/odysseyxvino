<?php

namespace App\Filament\Resources\ChatMessageReports\Pages;

use App\Filament\Resources\ChatMessageReports\ChatMessageReportResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewChatMessageReport extends ViewRecord
{
    protected static string $resource = ChatMessageReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
