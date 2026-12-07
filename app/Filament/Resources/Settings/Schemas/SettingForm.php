<?php

namespace App\Filament\Resources\Settings\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Setting')
                ->columns(2)
                ->schema([
                    TextInput::make('key')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(120)
                        ->helperText('e.g. delivery.min_order_amount'),
                    Select::make('type')
                        ->options([
                            'text' => 'Text',
                            'number' => 'Number',
                            'boolean' => 'Boolean',
                            'json' => 'JSON',
                        ])
                        ->required()
                        ->default('text'),
                    Textarea::make('value')
                        ->rows(4)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
