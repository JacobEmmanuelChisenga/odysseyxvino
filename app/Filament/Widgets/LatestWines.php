<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Wines\WineResource;
use App\Models\Wine;
use App\Support\AdminAccess;
use Filament\Actions\Action;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestWines extends TableWidget
{
    protected static ?int $sort = 3;

    public static function canView(): bool
    {
        return AdminAccess::can('catalog.wines');
    }

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = [
        'md' => 1,
        'xl' => 2,
    ];

    protected static ?string $heading = 'Recently added wines';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Wine::query()
                    ->with(['category', 'brand'])
                    ->latest('id')
                    ->limit(6)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->searchable(false)
                    ->weight('bold')
                    ->limit(28),
                TextColumn::make('category.name')
                    ->badge()
                    ->label('Category'),
                TextColumn::make('brand.name')
                    ->toggleable(),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->since()
                    ->label('Added'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (Wine $record): string => WineResource::getUrl('edit', ['record' => $record])),
            ])
            ->headerActions([
                Action::make('viewAll')
                    ->label('View all wines')
                    ->url(WineResource::getUrl('index')),
            ]);
    }
}
