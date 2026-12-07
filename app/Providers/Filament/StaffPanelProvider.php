<?php

namespace App\Providers\Filament;

use App\Providers\Filament\Concerns\ConfiguresStaffPanel;
use App\Support\StaffNavigation;
use Filament\Panel;
use Filament\PanelProvider;

class StaffPanelProvider extends PanelProvider
{
    use ConfiguresStaffPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureStaffPanel($panel, 'staff')
            ->homeUrl(fn (): string => StaffNavigation::portalHomeUrl());
    }

    protected function isLoginEntryPanel(): bool
    {
        return true;
    }
}
