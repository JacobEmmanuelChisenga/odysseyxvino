<?php

namespace App\Filament\Resources\Wines\Tables;

use App\Models\Wine;
use App\Support\WineImageUrl;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class WinesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('primary_image')
                    ->label('')
                    ->disk('public')
                    ->checkFileExistence()
                    ->height(48)
                    ->width(48)
                    ->getStateUsing(fn (Wine $record): ?string => WineImageUrl::columnState($record))
                    ->defaultImageUrl(fn (Wine $record): string => WineImageUrl::placeholder($record->name))
                    ->circular(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn ($record) => $record->brand?->name),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->badge()
                    ->sortable(),
                TextColumn::make('region.name')
                    ->label('Region')
                    ->toggleable(),
                TextColumn::make('variants_min_selling_price')
                    ->label('From')
                    ->money('ZMW')
                    ->sortable(),
                TextColumn::make('variants_sum_stock_quantity')
                    ->label('Stock')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state): string => ((int) $state) > 5 ? 'success' : (((int) $state) > 0 ? 'warning' : 'danger')),
                IconColumn::make('is_featured')
                    ->label('Feat.')
                    ->boolean(),
                IconColumn::make('status')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->since()
                    ->label('Updated')
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->striped()
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('brand_id')
                    ->label('Brand')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_featured')->label('Featured'),
                TernaryFilter::make('status')->label('Active'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No wines yet')
            ->emptyStateDescription('Create your first wine with pricing, stock, and images.')
            ->emptyStateIcon('heroicon-o-sparkles');
    }
}
