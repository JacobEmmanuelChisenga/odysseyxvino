<?php

namespace App\Providers\Filament;

use App\Filament\Resources\ChatMessageReports\ChatMessageReportResource;
use App\Filament\Resources\ChatMutes\ChatMuteResource;
use App\Filament\Resources\ChatRooms\ChatRoomResource;
use App\Filament\Resources\PostReports\PostReportResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Widgets\ModerationStatsOverview;
use App\Filament\Widgets\OpenReportsWidget;
use App\Providers\Filament\Concerns\ConfiguresStaffPanel;
use Filament\Panel;
use Filament\PanelProvider;

class CommunityPanelProvider extends PanelProvider
{
    use ConfiguresStaffPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureStaffPanel($panel, 'community');
    }

    protected function panelResources(): array
    {
        return [
            ChatRoomResource::class,
            ChatMuteResource::class,
            ChatMessageReportResource::class,
            PostResource::class,
            PostReportResource::class,
        ];
    }

    protected function panelWidgets(): array
    {
        return [
            ModerationStatsOverview::class,
            OpenReportsWidget::class,
        ];
    }
}
