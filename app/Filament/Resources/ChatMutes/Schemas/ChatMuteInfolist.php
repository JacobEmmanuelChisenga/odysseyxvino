<?php

namespace App\Filament\Resources\ChatMutes\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ChatMuteInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('user.name')->label('User'),
                TextEntry::make('mutedByUser.name')->label('Muted by'),
                TextEntry::make('muted_until')->dateTime()->placeholder('Indefinite'),
                TextEntry::make('reason')->columnSpanFull()->placeholder('—'),
            ]),
        ]);
    }
}
