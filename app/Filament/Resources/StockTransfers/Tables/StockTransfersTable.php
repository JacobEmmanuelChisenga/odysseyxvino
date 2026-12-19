<?php

namespace App\Filament\Resources\StockTransfers\Tables;

use App\Filament\Resources\StockTransfers\StockTransferActions;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StockTransfersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('transfer_number')->label('Transfer')->searchable()->weight('bold'),
                TextColumn::make('fromWarehouse.name')->label('From'),
                TextColumn::make('toWarehouse.name')->label('To'),
                TextColumn::make('status')->badge(),
                TextColumn::make('items_count')->counts('items')->label('Lines'),
                IconColumn::make('has_discrepancy')->label('Discrepancy')->boolean(),
                TextColumn::make('created_at')->since()->label('Opened'),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'requested' => 'Requested',
                    'approved' => 'Approved',
                    'dispatched' => 'Dispatched',
                    'received' => 'Received',
                    'cancelled' => 'Cancelled',
                ]),
                TernaryFilter::make('has_discrepancy')->label('Discrepancy'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()->visible(fn ($record): bool => $record->status === 'draft'),
                ...StockTransferActions::make(),
            ])
            ->emptyStateHeading('No stock transfers')
            ->emptyStateDescription('Transfers stay in draft until they are submitted for central approval.');
    }
}
