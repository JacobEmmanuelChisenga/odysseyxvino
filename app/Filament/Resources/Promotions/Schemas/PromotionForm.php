<?php

namespace App\Filament\Resources\Promotions\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PromotionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Promotion')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(120)->columnSpanFull(),
                    Select::make('type')
                        ->options([
                            'percentage' => 'Percentage',
                            'fixed_amount' => 'Fixed amount (ZMW)',
                        ])
                        ->required()
                        ->live(),
                    TextInput::make('value')
                        ->numeric()
                        ->required()
                        ->minValue(0)
                        ->suffix(fn ($get) => $get('type') === 'percentage' ? '%' : 'ZMW'),
                    DatePicker::make('start_date')->required(),
                    DatePicker::make('end_date')->required()->afterOrEqual('start_date'),
                    Toggle::make('status')->label('Active')->default(true)->inline(false)->required(),
                ]),
            Section::make('Products')
                ->schema([
                    Repeater::make('products')
                        ->relationship()
                        ->schema([
                            Select::make('wine_id')
                                ->label('Wine')
                                ->relationship('wine', 'name')
                                ->searchable()
                                ->preload()
                                ->required(),
                        ])
                        ->defaultItems(0)
                        ->addActionLabel('Add wine')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
