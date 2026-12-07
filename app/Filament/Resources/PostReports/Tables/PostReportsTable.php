<?php

namespace App\Filament\Resources\PostReports\Tables;

use App\Services\Community\CommunityModerationService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PostReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reporter.name')->label('Reporter')->searchable(),
                TextColumn::make('post.user.name')->label('Post author')->searchable(),
                TextColumn::make('post.content')->label('Post')->limit(50)->placeholder('—'),
                TextColumn::make('reason')->limit(40)->placeholder('—'),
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
                        app(CommunityModerationService::class)->dismissReport($record);
                        Notification::make()->title('Report dismissed')->success()->send();
                    }),
                Action::make('hidePost')
                    ->label('Hide post')
                    ->icon('heroicon-o-eye-slash')
                    ->color('warning')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalDescription('Hides the reported post from the public feed and marks this report as actioned.')
                    ->action(function ($record): void {
                        app(CommunityModerationService::class)->actionReport($record, removePost: true);
                        Notification::make()->title('Post hidden')->success()->send();
                    }),
                Action::make('deletePost')
                    ->label('Delete post')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalDescription('Permanently deletes the reported post and marks this report as actioned.')
                    ->action(function ($record): void {
                        app(CommunityModerationService::class)->actionReportAndDelete($record);
                        Notification::make()->title('Post deleted')->success()->send();
                    }),
            ]);
    }
}
