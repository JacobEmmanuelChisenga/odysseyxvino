<?php

namespace App\Filament\Resources\PostReports\Pages;

use App\Filament\Resources\PostReports\PostReportResource;
use App\Services\Community\CommunityModerationService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewPostReport extends ViewRecord
{
    protected static string $resource = PostReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('dismiss')
                ->visible(fn () => $this->record->status === 'pending')
                ->color('gray')
                ->requiresConfirmation()
                ->action(function (): void {
                    app(CommunityModerationService::class)->dismissReport($this->record);
                    $this->record->refresh();
                    Notification::make()->title('Report dismissed')->success()->send();
                }),
            Action::make('hidePost')
                ->label('Hide post')
                ->icon('heroicon-o-eye-slash')
                ->color('warning')
                ->visible(fn () => $this->record->status === 'pending')
                ->requiresConfirmation()
                ->action(function (): void {
                    app(CommunityModerationService::class)->actionReport($this->record);
                    $this->record->refresh();
                    Notification::make()->title('Post hidden')->success()->send();
                }),
            Action::make('deletePost')
                ->label('Delete post')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->visible(fn () => $this->record->status === 'pending')
                ->requiresConfirmation()
                ->action(function (): void {
                    app(CommunityModerationService::class)->actionReportAndDelete($this->record);
                    Notification::make()->title('Post deleted')->success()->send();
                    $this->redirect(PostReportResource::getUrl('index'));
                }),
        ];
    }
}
