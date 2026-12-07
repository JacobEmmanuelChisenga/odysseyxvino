<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('phone')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('email')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('user_type')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'staff' ? 'info' : 'gray'),
                TextColumn::make('role')
                    ->badge()
                    ->placeholder('—')
                    ->formatStateUsing(fn (?string $state): string => $state ? str_replace('_', ' ', $state) : '—'),
                IconColumn::make('status')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->filters([
                SelectFilter::make('user_type')
                    ->options([
                        'customer' => 'Customer',
                        'staff' => 'Staff',
                    ]),
                SelectFilter::make('role')
                    ->options([
                        'super_admin' => 'Super Admin',
                        'admin' => 'Admin',
                        'operations' => 'Operations',
                        'store_staff' => 'Store Staff',
                        'warehouse' => 'Warehouse',
                        'finance' => 'Finance',
                        'experience_coordinator' => 'Experience Coordinator',
                        'moderator' => 'Moderator',
                        'driver' => 'Driver',
                        'chef' => 'Chef',
                    ]),
                TernaryFilter::make('status')->label('Active'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('toggleStatus')
                    ->label(fn ($record) => $record->status ? 'Deactivate' : 'Activate')
                    ->icon(fn ($record) => $record->status ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle')
                    ->color(fn ($record) => $record->status ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function ($record): void {
                        $record->update(['status' => ! $record->status]);

                        Notification::make()
                            ->title($record->status ? 'User activated' : 'User deactivated')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ])
            ->emptyStateHeading('No users yet');
    }
}
