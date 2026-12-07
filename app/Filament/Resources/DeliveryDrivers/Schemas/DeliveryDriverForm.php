<?php

namespace App\Filament\Resources\DeliveryDrivers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeliveryDriverForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Driver')
                ->columns(2)
                ->schema([
                    Select::make('user_id')
                        ->label('Staff user')
                        ->relationship(
                            'user',
                            'name',
                            fn ($query) => $query->where('user_type', 'staff')->whereIn('role', ['delivery', 'driver']),
                        )
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('status')
                        ->options([
                            'available' => 'Available',
                            'busy' => 'Busy',
                            'inactive' => 'Inactive',
                        ])
                        ->required()
                        ->default('available'),
                    TextInput::make('vehicle_type')->maxLength(80),
                    TextInput::make('vehicle_number')->maxLength(40),
                ]),
        ]);
    }
}
