<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Services\Community\CommunityModerationService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Author')
                    ->searchable()
                    ->description(fn ($record) => $record->user?->customerProfile?->chat_nickname),
                TextColumn::make('content')
                    ->limit(60)
                    ->placeholder('—'),
                TextColumn::make('post_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state))),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'removed' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('reactions_count')->label('Likes')->badge(),
                TextColumn::make('comments_count')->label('Comments')->badge(),
                TextColumn::make('reports_count')->label('Reports')->badge()->color('warning'),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->filters([
                SelectFilter::make('status')->options([
                    'active' => 'Active',
                    'removed' => 'Removed',
                ]),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('remove')
                    ->label('Hide')
                    ->icon('heroicon-o-eye-slash')
                    ->color('warning')
                    ->visible(fn ($record) => $record->status === 'active' && ! $record->trashed())
                    ->requiresConfirmation()
                    ->modalDescription('The post will be hidden from the public feed.')
                    ->action(function ($record): void {
                        app(CommunityModerationService::class)->removePost($record->id);
                        Notification::make()->title('Post hidden from feed')->success()->send();
                    }),
                Action::make('restore')
                    ->label('Restore')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'removed' || $record->trashed())
                    ->requiresConfirmation()
                    ->action(function ($record): void {
                        app(CommunityModerationService::class)->restorePost($record->id);
                        Notification::make()->title('Post restored')->success()->send();
                    }),
                Action::make('delete')
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Permanently deletes the post and its photos.')
                    ->action(function ($record): void {
                        app(CommunityModerationService::class)->deletePost($record->id);
                        Notification::make()->title('Post deleted')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('hide')
                        ->label('Hide from feed')
                        ->icon('heroicon-o-eye-slash')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $service = app(CommunityModerationService::class);
                            $records->each(fn ($record) => $service->removePost($record->id));
                            Notification::make()->title('Posts hidden')->success()->send();
                        }),
                    BulkAction::make('delete')
                        ->label('Delete permanently')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $service = app(CommunityModerationService::class);
                            $records->each(fn ($record) => $service->deletePost($record->id));
                            Notification::make()->title('Posts deleted')->success()->send();
                        }),
                ]),
            ]);
    }
}
