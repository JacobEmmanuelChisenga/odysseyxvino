<?php

namespace App\Support;

use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Filament\Pages\Page;
use Livewire\Component;

class StaffNavigation
{
    public static function homeUrl(): string
    {
        return Filament::getUrl();
    }

    public static function homeLabel(): string
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'driver' => 'Home',
            default => 'Dashboard',
        };
    }

    public static function isHomePage(?Component $livewire = null): bool
    {
        $livewire ??= \Livewire\Livewire::current();

        if (! $livewire instanceof Page) {
            return true;
        }

        if ($livewire instanceof Dashboard) {
            return true;
        }

        $panel = Filament::getCurrentPanel();

        if (! $panel) {
            return true;
        }

        return $livewire::getRoutePath($panel) === '/';
    }

    public static function portalHomeUrl(): string
    {
        return route('portal');
    }

    /**
     * @return array{show: bool, homeUrl: string, homeLabel: string, variant?: string}
     */
    public static function portalHomeContext(): array
    {
        return [
            'show' => true,
            'homeUrl' => static::portalHomeUrl(),
            'homeLabel' => 'Home',
            'variant' => 'login',
        ];
    }

    public static function isStaffLoginPage(?Component $livewire = null): bool
    {
        $livewire ??= \Livewire\Livewire::current();

        if ($livewire instanceof \App\Filament\Pages\StaffLogin) {
            return true;
        }

        return request()->routeIs('filament.*.auth.login');
    }

    /**
     * @return array{show: bool, homeUrl: string, homeLabel: string}
     */
    public static function homeNavContext(?Component $livewire = null): array
    {
        return [
            'show' => Filament::auth()->check() && ! static::isHomePage($livewire),
            'homeUrl' => static::homeUrl(),
            'homeLabel' => static::homeLabel(),
        ];
    }
}
