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
                    TextInput::make('location')->maxLength(200),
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
