<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Services\Community\CommunityModerationService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewPost extends ViewRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('hide')
                ->label('Hide from feed')
                ->icon('heroicon-o-eye-slash')
                ->color('warning')
                ->visible(fn () => $this->record->status === 'active' && ! $this->record->trashed())
                ->requiresConfirmation()
                ->action(function (): void {
                    app(CommunityModerationService::class)->removePost($this->record->id);
                    $this->record->refresh();
                    Notification::make()->title('Post hidden from feed')->success()->send();
                }),
            Action::make('restore')
                ->label('Restore')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('success')
                ->visible(fn () => $this->record->status === 'removed' || $this->record->trashed())
                ->requiresConfirmation()
                ->action(function (): void {
                    app(CommunityModerationService::class)->restorePost($this->record->id);
                    $this->record->refresh();
                    Notification::make()->title('Post restored')->success()->send();
                }),
            Action::make('delete')
                ->label('Delete permanently')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('Permanently deletes the post and its photos.')
                ->action(function (): void {
                    app(CommunityModerationService::class)->deletePost($this->record->id);
                    Notification::make()->title('Post deleted')->success()->send();
                    $this->redirect(PostResource::getUrl('index'));
                }),
        ];
    }
}
