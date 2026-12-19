<?php

namespace App\Filament\Resources\Warehouses\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WarehouseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Warehouse')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('code')->maxLength(20)->unique(ignoreRecord: true),
                    TextInput::make('city')->maxLength(120),
                    TextInput::make('location')->label('Location label')->maxLength(200),
                    TextInput::make('address')->columnSpanFull(),
                    TextInput::make('latitude')->numeric()->minValue(-90)->maxValue(90),
                    TextInput::make('longitude')->numeric()->minValue(-180)->maxValue(180),
                    TextInput::make('phone')->tel()->maxLength(30),
                    TextInput::make('opens_at')->label('Opens')->placeholder('08:00'),
                    TextInput::make('closes_at')->label('Closes')->placeholder('18:00'),
                    Toggle::make('delivers')->label('Accepts deliveries')->default(true)->inline(false),
                    Select::make('manager_id')
                        ->label('Manager')
                        ->relationship(
                            'manager',
                            'name',
                            fn ($query) => $query->where('user_type', 'staff')
                                ->whereIn('role', ['warehouse', 'admin', 'super_admin']),
                        )
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Toggle::make('status')->label('Active')->default(true)->inline(false)->required(),
                ]),
        ]);
    }
}
