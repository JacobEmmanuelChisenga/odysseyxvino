<?php

namespace App\Filament\Resources\Menus\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Menu')->columns(2)->schema([
                TextInput::make('name')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, $get) => filled($get('slug')) ?: $set('slug', Str::slug((string) $state))),
                TextInput::make('slug')->required()->unique(ignoreRecord: true),
                Toggle::make('status')->label('Active')->default(true)->inline(false),
                Textarea::make('description')->rows(2)->columnSpanFull(),
                Textarea::make('starter')->label('Starter')->rows(2)->columnSpanFull(),
                Textarea::make('main_course')->label('Main course')->rows(3)->columnSpanFull(),
                Textarea::make('dessert')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }
}
