<?php

namespace App\Filament\Resources\Posts\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Post')->columns(2)->schema([
                TextEntry::make('user.name')->label('Author'),
                TextEntry::make('user.customerProfile.chat_nickname')->label('Nickname')->placeholder('—'),
                TextEntry::make('post_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state))),
                TextEntry::make('status')->badge(),
                TextEntry::make('wine.name')->label('Tagged wine')->placeholder('—'),
                TextEntry::make('room.name')->label('Community room')->placeholder('—'),
                TextEntry::make('content')->columnSpanFull()->placeholder('—'),
                ImageEntry::make('preview_image')
                    ->label('Photo')
                    ->disk('public')
                    ->columnSpanFull()
                    ->visible(fn ($record) => filled($record->media->first()?->image_path))
                    ->getStateUsing(fn ($record) => $record->media->first()?->image_path),
                TextEntry::make('reactions_count')->label('Likes'),
                TextEntry::make('comments_count')->label('Comments'),
                TextEntry::make('reports_count')->label('Reports'),
                TextEntry::make('created_at')->dateTime(),
                TextEntry::make('deleted_at')->dateTime()->placeholder('—'),
            ]),
        ]);
    }
}
