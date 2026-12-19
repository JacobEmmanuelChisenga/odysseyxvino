<?php

namespace App\Filament\Resources\Warehouses\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class WarehousesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('bold'),
                TextColumn::make('code')->placeholder('—'),
                TextColumn::make('city')->placeholder('—'),
                IconColumn::make('delivers')->boolean(),
                TextColumn::make('manager.name')->label('Manager')->placeholder('—'),
                TextColumn::make('inventories_count')->counts('inventories')->label('SKUs')->badge(),
                IconColumn::make('status')->label('Active')->boolean(),
            ])
            ->defaultSort('name')
            ->striped()
            ->filters([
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
            ]);
    }
}
