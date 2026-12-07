<?php

namespace App\Filament\Resources\Chefs\Schemas;

use App\Support\AdminAccess;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ChefForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120),
                Select::make('status')->options([
                    'available' => 'Available',
                    'busy' => 'Busy',
                    'inactive' => 'Inactive',
                ])->required()->default('available'),
                TextInput::make('rating')->numeric()->minValue(0)->maxValue(5)->step(0.1),
                Select::make('user_id')
                    ->label('Linked staff user')
                    ->relationship(
                        'user',
                        'name',
                        fn ($query) => $query->where('user_type', 'staff'),
                    )
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Required for portal access. Staff signs in at /chef with their email + password. Saving sets their role to Chef when needed.')
                    ->visible(fn (): bool => AdminAccess::can('experiences.chefs')),
                Textarea::make('bio')->rows(3)->columnSpanFull(),
                FileUpload::make('photo')
                    ->image()
                    ->disk('public')
                    ->directory('chefs')
                    ->visibility('public')
                    ->columnSpanFull(),
            ]),
        ]);
    }
}
