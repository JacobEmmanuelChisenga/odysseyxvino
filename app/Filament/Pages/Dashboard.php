<?php

namespace App\Filament\Pages;

use App\Support\StaffAccess;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Dashboard';

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return StaffAccess::dashboardTitle();
    }

    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'md' => 2,
            'xl' => 3,
        ];
    }

    public function getWidgets(): array
    {
        return Filament::getWidgets();
    }
}
