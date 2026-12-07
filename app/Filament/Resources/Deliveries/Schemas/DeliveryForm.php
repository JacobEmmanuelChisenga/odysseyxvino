<?php

namespace App\Filament\Resources\Deliveries\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeliveryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Delivery')
                ->columns(2)
                ->schema([
                    Select::make('order_id')
                        ->relationship('order', 'order_number')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('delivery_driver_id')
                        ->label('Driver')
                        ->relationship(
                            'deliveryDriver',
                            'id',
                            fn ($query) => $query->with('user'),
                        )
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->user?->name ?: "Driver #{$record->id}")
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Select::make('status')
                        ->options([
                            'pending' => 'Pending',
                            'confirmed' => 'Confirmed',
                            'preparing' => 'Preparing',
                            'ready_for_delivery' => 'Ready for delivery',
                            'assigned' => 'Driver assigned',
                            'picked_up' => 'Picked up',
                            'out_for_delivery' => 'Out for delivery',
                            'delivered' => 'Delivered',
                            'cancelled' => 'Cancelled',
                            'failed' => 'Failed',
                            'returned' => 'Returned',
                        ])
                        ->required()
                        ->default('pending')
                        ->live(),
                    DateTimePicker::make('assigned_at')->seconds(false),
                    DateTimePicker::make('delivered_at')->seconds(false),
                    Textarea::make('delivery_notes')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
