<?php

namespace App\Filament\Resources\DeliveryZones\Schemas;

use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeliveryZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Zone')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(120)
                        ->columnSpanFull(),
                    TextInput::make('delivery_fee')
                        ->label('Delivery fee (ZMW)')
                        ->numeric()
                        ->required()
                        ->minValue(0)
                        ->prefix('K'),
                    TagsInput::make('areas')
                        ->label('Areas served')
                        ->placeholder('Add area name')
                        ->helperText('Match customer address area to this zone (e.g. Kabulonga, Roma).')
                        ->columnSpanFull(),
                    TextInput::make('estimated_delivery_minutes_min')
                        ->label('Est. delivery min (minutes)')
                        ->numeric()
                        ->minValue(0),
                    TextInput::make('estimated_delivery_minutes_max')
                        ->label('Est. delivery max (minutes)')
                        ->numeric()
                        ->minValue(0),
                    Toggle::make('status')
                        ->label('Active')
                        ->default(true)
                        ->inline(false)
                        ->required(),
                ]),
        ]);
    }
}
