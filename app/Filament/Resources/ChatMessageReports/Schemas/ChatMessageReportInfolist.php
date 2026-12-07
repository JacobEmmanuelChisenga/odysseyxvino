<?php

namespace App\Filament\Resources\ChatMessageReports\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ChatMessageReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('reporter.name')->label('Reporter'),
                TextEntry::make('status')->badge(),
                TextEntry::make('message.user.name')->label('Author'),
                TextEntry::make('message.body')->label('Message')->columnSpanFull(),
                TextEntry::make('reason')->columnSpanFull(),
                TextEntry::make('created_at')->since(),
            ]),
        ]);
    }
}
