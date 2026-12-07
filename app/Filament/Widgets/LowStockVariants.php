<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inventories\InventoryResource;
use App\Filament\Resources\Wines\WineResource;
use App\Models\Inventory;
use App\Models\WineVariant;
use App\Support\AdminAccess;
use App\Support\FilamentPanelResources;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockVariants extends TableWidget
{
    protected static ?int $sort = 4;

    public static function canView(): bool
    {
        return AdminAccess::can(['catalog.wines', 'operations.inventory']);
    }

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Stock attention';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                WineVariant::query()
                    ->with('wine')
                    ->where('status', true)
                    ->where('stock_quantity', '<=', 5)
                    ->orderBy('stock_quantity')
                    ->limit(8)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('wine.name')
                    ->label('Wine')
                    ->weight('bold')
                    ->limit(30),
                TextColumn::make('sku')
                    ->label('SKU')
                    ->copyable(),
                TextColumn::make('selling_price')
                    ->label('Price')
                    ->money('ZMW'),
                TextColumn::make('stock_quantity')
                    ->label('Stock')
                    ->badge()
                    ->color(fn (int $state): string => $state <= 0 ? 'danger' : 'warning'),
            ])
            ->recordActions([
                Action::make('restock')
                    ->label('Manage')
                    ->url(fn (WineVariant $record): string => static::manageUrl($record))
                    ->visible(fn (WineVariant $record): bool => static::manageUrl($record) !== '#'),
            ]);
    }

    private static function manageUrl(WineVariant $record): string
    {
        $wineUrl = FilamentPanelResources::urlIfRegistered(
            WineResource::class,
            'edit',
            ['record' => $record->wine_id],
        );

        if ($wineUrl) {
            return $wineUrl;
        }

        $inventory = Inventory::query()
            ->where('wine_variant_id', $record->id)
            ->first();

        if ($inventory) {
            $inventoryUrl = FilamentPanelResources::urlIfRegistered(
                InventoryResource::class,
                'edit',
                ['record' => $inventory],
            );

            if ($inventoryUrl) {
                return $inventoryUrl;
            }
        }

        return FilamentPanelResources::urlIfRegistered(InventoryResource::class, 'index') ?? '#';
    }
}
