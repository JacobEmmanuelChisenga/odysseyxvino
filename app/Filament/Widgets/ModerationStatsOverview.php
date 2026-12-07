<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ChatMessageReports\ChatMessageReportResource;
use App\Filament\Resources\PostReports\PostReportResource;
use App\Models\ChatMessageReport;
use App\Models\ChatMute;
use App\Models\ChatRoom;
use App\Models\PostReport;
use App\Support\AdminAccess;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ModerationStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Community moderation';

    protected ?string $description = 'Reports and mutes needing attention.';

    public static function canView(): bool
    {
        return AdminAccess::can(['community.moderation', 'community.rooms']);
    }

    protected function getStats(): array
    {
        $openPosts = PostReport::query()->whereIn('status', ['pending', 'open', 'new'])->count();
        if ($openPosts === 0) {
            $openPosts = PostReport::query()->where('status', '!=', 'resolved')->where('status', '!=', 'dismissed')->count();
        }

        $openChat = ChatMessageReport::query()->whereIn('status', ['pending', 'open', 'new'])->count();
        if ($openChat === 0) {
            $openChat = ChatMessageReport::query()->where('status', '!=', 'resolved')->where('status', '!=', 'dismissed')->count();
        }

        $mutes = ChatMute::query()->count();
        $rooms = ChatRoom::query()->where('is_active', true)->count();

        return [
            Stat::make('Post reports', (string) $openPosts)
                ->description('Open queue')
                ->descriptionIcon(Heroicon::OutlinedFlag, IconPosition::Before)
                ->color($openPosts > 0 ? 'warning' : 'success')
                ->url(PostReportResource::getUrl('index')),
            Stat::make('Chat reports', (string) $openChat)
                ->description('Flagged messages')
                ->descriptionIcon(Heroicon::OutlinedChatBubbleLeftRight, IconPosition::Before)
                ->color($openChat > 0 ? 'warning' : 'success')
                ->url(ChatMessageReportResource::getUrl('index')),
            Stat::make('Active rooms', (string) $rooms)
                ->description("{$mutes} mutes on record")
                ->descriptionIcon(Heroicon::OutlinedUserGroup, IconPosition::Before)
                ->color('primary'),
        ];
    }
}
