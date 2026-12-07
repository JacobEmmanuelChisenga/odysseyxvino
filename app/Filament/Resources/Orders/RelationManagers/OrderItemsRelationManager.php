<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrderItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Line items';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('wineVariant.wine.name')
                    ->label('Wine')
                    ->weight('bold'),
                TextColumn::make('wineVariant.sku')
                    ->label('SKU'),
                TextColumn::make('wineVariant.vintage')
                    ->label('Vintage')
                    ->placeholder('—'),
                TextColumn::make('quantity'),
                TextColumn::make('unit_price')
                    ->money('ZMW'),
                TextColumn::make('subtotal')
                    ->money('ZMW'),
            ])
            ->paginated(false)
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
