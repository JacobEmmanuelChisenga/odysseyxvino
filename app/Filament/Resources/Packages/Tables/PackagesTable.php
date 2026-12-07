<?php

namespace App\Filament\Resources\Packages\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PackagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_image')
                    ->disk('public')
                    ->label('Cover')
                    ->square(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->placeholder('—'),
                TextColumn::make('package_type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', $state)),
                TextColumn::make('pricing_type')
                    ->badge()
                    ->toggleable(),
                TextColumn::make('base_price')
                    ->money('ZMW')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'draft' => 'warning',
                        'archived' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('min_guests')
                    ->label('Guests')
                    ->formatStateUsing(fn ($record) => $record->min_guests && $record->max_guests
                        ? "{$record->min_guests}–{$record->max_guests}"
                        : '—'),
            ])
            ->defaultSort('sort_order')
            ->striped()
            ->filters([
                SelectFilter::make('status')->options([
                    'active' => 'Active',
                    'draft' => 'Draft',
                    'archived' => 'Archived',
                ]),
                SelectFilter::make('package_type')->options([
                    'wine_package' => 'Wine package',
                    'food_wine_package' => 'Wine + food',
                    'wine_experience' => 'Wine tasting',
                    'chef_experience' => 'Chef experience',
                    'social_experience' => 'Social experience',
                    'event_package' => 'Event',
                    'luxury_experience' => 'Luxury',
                    'custom_experience' => 'Custom',
                ]),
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
