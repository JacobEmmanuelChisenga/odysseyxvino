<?php

namespace App\Filament\Resources\ChatMutes\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ChatMuteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Mute')
                ->columns(2)
                ->schema([
                    Select::make('user_id')
                        ->label('User')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    DateTimePicker::make('muted_until')
                        ->label('Muted until')
                        ->helperText('Leave empty for indefinite mute.')
                        ->seconds(false),
                    Select::make('muted_by')
                        ->label('Muted by')
                        ->relationship('mutedByUser', 'name')
                        ->default(fn () => auth()->id())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Textarea::make('reason')->rows(3)->columnSpanFull(),
                ]),
        ]);
    }
}
