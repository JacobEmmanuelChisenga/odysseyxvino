<?php

namespace App\Filament\Resources\StockTransfers\Schemas;

use App\Models\Warehouse;
use App\Models\WineVariant;
use App\Services\Dispatch\BranchOrderService;
use App\Support\AdminAccess;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;

class StockTransferForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Warehouses')
                ->columns(2)
                ->schema([
                    Select::make('from_warehouse_id')
                        ->label('Sending warehouse')
                        ->options(fn (): array => self::sendingOptions())
                        ->default(fn (): ?int => array_key_first(self::sendingOptions()))
                        ->searchable()
                        ->required()
                        ->live(),
                    Select::make('to_warehouse_id')
                        ->label('Receiving warehouse')
                        ->options(fn ($get): array => Warehouse::query()
                            ->whereKeyNot($get('from_warehouse_id'))
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->required(),
                    Textarea::make('notes')
                        ->columnSpanFull()
                        ->rows(2),
                ]),
            Section::make('Bottles')
                ->schema([
                    Repeater::make('items')
                        ->schema([
                            Select::make('wine_variant_id')
                                ->label('Wine')
                                ->options(fn (): array => WineVariant::query()
                                    ->with('wine')
                                    ->orderBy('sku')
                                    ->get()
                                    ->mapWithKeys(fn (WineVariant $variant) => [$variant->id => $variant->label])
                                    ->all())
                                ->searchable()
                                ->required(),
                            TextInput::make('quantity')
                                ->numeric()
                                ->required()
                                ->minValue(1)
                                ->default(1),
                        ])
                        ->columns(2)
                        ->minItems(1)
                        ->defaultItems(1)
                        ->addActionLabel('Add wine'),
                ]),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private static function sendingOptions(): array
    {
        $user = AdminAccess::user();
        $query = Warehouse::query()->orderBy('name');

        if ($user && AdminAccess::normalizedRole($user) === 'warehouse') {
            $ids = app(BranchOrderService::class)->assignedWarehouseIds($user) ?? new Collection;
            $query->whereIn('id', $ids);
        }

        return $query->pluck('name', 'id')->all();
    }
}
