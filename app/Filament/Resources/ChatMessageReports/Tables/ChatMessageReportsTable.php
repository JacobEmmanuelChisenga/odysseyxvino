<?php

namespace App\Filament\Resources\ChatMessageReports\Tables;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ChatMessageReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reporter.name')->label('Reporter')->searchable(),
                TextColumn::make('message.body')->label('Message')->limit(50),
                TextColumn::make('reason')->limit(30),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'reviewed', 'actioned' => 'success',
                        'dismissed' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'reviewed' => 'Reviewed',
                    'dismissed' => 'Dismissed',
                    'actioned' => 'Actioned',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('dismiss')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->action(function ($record): void {
                        $record->update(['status' => 'dismissed']);
                        Notification::make()->title('Report dismissed')->success()->send();
                    }),
            ]);
    }
}
