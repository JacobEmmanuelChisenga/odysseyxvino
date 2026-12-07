<?php

namespace App\Filament\Resources\PostReports\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Report')->columns(2)->schema([
                TextEntry::make('reporter.name')->label('Reporter'),
                TextEntry::make('status')->badge(),
                TextEntry::make('reason')->columnSpanFull()->placeholder('—'),
                TextEntry::make('created_at')->since(),
            ]),
            Section::make('Reported post')->columns(2)->schema([
                TextEntry::make('post.user.name')->label('Author'),
                TextEntry::make('post.status')->label('Post status')->badge(),
                TextEntry::make('post.content')->columnSpanFull()->placeholder('—'),
                ImageEntry::make('post_preview')
                    ->label('Photo')
                    ->disk('public')
                    ->columnSpanFull()
                    ->visible(fn ($record) => filled($record->post?->media->first()?->image_path))
                    ->getStateUsing(fn ($record) => $record->post?->media->first()?->image_path),
            ]),
        ]);
    }
}
