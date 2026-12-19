<?php

namespace App\Filament\Resources\StockTransfers;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StockTransferInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Transfer')
                ->columns(3)
                ->schema([
                    TextEntry::make('transfer_number')->label('Transfer'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('has_discrepancy')->label('Discrepancy')->badge()->formatStateUsing(fn (bool $state): string => $state ? 'Needs review' : 'None'),
                    TextEntry::make('fromWarehouse.name')->label('Sending'),
                    TextEntry::make('toWarehouse.name')->label('Receiving'),
                    TextEntry::make('initiator.name')->label('Requested by'),
                    TextEntry::make('approver.name')->label('Approved by')->placeholder('—'),
                    TextEntry::make('dispatcher.name')->label('Dispatched by')->placeholder('—'),
                    TextEntry::make('receiver.name')->label('Received by')->placeholder('—'),
                    TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
                ]),
            Section::make('Quantities')
                ->schema([
                    RepeatableEntry::make('items')
                        ->schema([
                            TextEntry::make('wineVariant.label')->label('Wine'),
                            TextEntry::make('quantity_requested')->label('Requested'),
                            TextEntry::make('quantity_dispatched')->label('Dispatched'),
                            TextEntry::make('quantity_received')->label('Received'),
                            TextEntry::make('discrepancy_quantity')->label('Discrepancy'),
                            TextEntry::make('discrepancy_reason')->placeholder('—'),
                        ])
                        ->columns(6),
                ]),
            Section::make('History')
                ->schema([
                    RepeatableEntry::make('events')
                        ->schema([
                            TextEntry::make('action')->badge(),
                            TextEntry::make('to_status')->label('Status'),
                            TextEntry::make('user.name')->label('By')->placeholder('—'),
                            TextEntry::make('notes')->placeholder('—'),
                            TextEntry::make('created_at')->dateTime(),
                        ])
                        ->columns(5),
                ]),
        ]);
    }
}
