<?php

namespace App\Filament\Resources\AuditLogs\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AuditLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Event')
                ->columns(2)
                ->schema([
                    TextEntry::make('action')->badge(),
                    TextEntry::make('user.name')->label('Actor')->placeholder('System'),
                    TextEntry::make('description')->columnSpanFull()->placeholder('—'),
                    TextEntry::make('auditable_type')->label('Model')->placeholder('—'),
                    TextEntry::make('auditable_id')->label('Record ID')->placeholder('—'),
                    TextEntry::make('ip_address')->placeholder('—'),
                    TextEntry::make('created_at')->dateTime(),
                    TextEntry::make('old_values')
                        ->label('Old values')
                        ->formatStateUsing(fn ($state) => $state ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '—')
                        ->columnSpanFull(),
                    TextEntry::make('new_values')
                        ->label('New values')
                        ->formatStateUsing(fn ($state) => $state ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '—')
                        ->columnSpanFull(),
                    TextEntry::make('user_agent')->placeholder('—')->columnSpanFull(),
                ]),
        ]);
    }
}
