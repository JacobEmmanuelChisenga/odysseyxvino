<?php

namespace App\Filament\Resources\Inventories\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InventoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Stock level')
                ->columns(2)
                ->schema([
                    Select::make('warehouse_id')
                        ->relationship('warehouse', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('wine_variant_id')
                        ->label('Variant')
                        ->relationship(
                            'wineVariant',
                            'sku',
                            fn ($query) => $query->with('wine'),
                        )
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->label)
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('quantity')
                        ->label('On hand')
                        ->numeric()
                        ->required()
                        ->minValue(0)
                        ->default(0),
                    TextInput::make('quantity_reserved')
                        ->label('Reserved')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->disabled()
                        ->dehydrated(false),
                ]),
        ]);
    }
}
