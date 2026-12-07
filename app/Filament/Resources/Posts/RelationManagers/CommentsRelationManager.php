<?php

namespace App\Filament\Resources\Posts\RelationManagers;

use App\Services\Community\CommunityModerationService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';

    protected static ?string $title = 'Comments';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->columns([
                TextColumn::make('user.name')->label('Author')->searchable(),
                TextColumn::make('body')->limit(80),
                TextColumn::make('parent_id')->label('Reply')->placeholder('Top-level'),
                TextColumn::make('created_at')->since(),
                TextColumn::make('deleted_at')->label('Deleted')->since()->placeholder('—'),
            ])
            ->defaultSort('id')
            ->headerActions([])
            ->recordActions([
                Action::make('delete')
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn ($record) => ! $record->trashed())
                    ->requiresConfirmation()
                    ->action(function ($record): void {
                        app(CommunityModerationService::class)->deleteComment($record->id);
                        Notification::make()->title('Comment deleted')->success()->send();
                    }),
            ])
            ->toolbarActions([]);
    }
}
