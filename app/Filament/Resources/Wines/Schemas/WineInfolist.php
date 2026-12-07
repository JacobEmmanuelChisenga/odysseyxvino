<?php

namespace App\Filament\Resources\Wines\Schemas;

use App\Support\WineImageUrl;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WineInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Overview')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name')
                            ->columnSpanFull(),
                        TextEntry::make('brand.name')
                            ->label('Brand'),
                        TextEntry::make('category.name')
                            ->label('Category')
                            ->badge(),
                        TextEntry::make('region.name')
                            ->label('Region'),
                        TextEntry::make('alcohol_percentage')
                            ->label('ABV')
                            ->suffix('%'),
                        TextEntry::make('body'),
                        TextEntry::make('sweetness'),
                        IconEntry::make('is_featured')
                            ->label('Featured')
                            ->boolean(),
                        IconEntry::make('status')
                            ->label('Active')
                            ->boolean(),
                        TextEntry::make('description')
                            ->columnSpanFull(),
                        TextEntry::make('tasting_notes')
                            ->columnSpanFull(),
                        TextEntry::make('food_pairing')
                            ->label('Food pairings')
                            ->columnSpanFull(),
                    ]),

                Section::make('Variants')
                    ->schema([
                        RepeatableEntry::make('variants')
                            ->schema([
                                TextEntry::make('sku')->label('SKU'),
                                TextEntry::make('vintage'),
                                TextEntry::make('volume_ml')->suffix(' ml'),
                                TextEntry::make('selling_price')->money('ZMW'),
                                TextEntry::make('stock_quantity')->label('Stock'),
                                IconEntry::make('status')->boolean(),
                            ])
                            ->columns(3),
                    ]),

                Section::make('Gallery')
                    ->schema([
                        RepeatableEntry::make('images')
                            ->schema([
                                ImageEntry::make('image_path')
                                    ->disk('public')
                                    ->checkFileExistence()
                                    ->defaultImageUrl(WineImageUrl::placeholder())
                                    ->label('Image'),
                                IconEntry::make('is_primary')
                                    ->label('Primary')
                                    ->boolean(),
                                TextEntry::make('sort_order'),
                            ])
                            ->columns(3),
                    ]),
            ]);
    }
}
