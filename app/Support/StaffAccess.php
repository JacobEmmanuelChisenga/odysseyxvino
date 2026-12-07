<?php

namespace App\Support;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Panel;

class StaffAccess
{
    public static function panelId(?User $user = null): ?string
    {
        $role = AdminAccess::normalizedRole($user);

        if (! $role) {
            return null;
        }

        foreach (config('staff.panels', []) as $panelId => $config) {
            if (in_array($role, $config['roles'] ?? [], true)) {
                return $panelId;
            }
        }

        return null;
    }

    public static function homePath(?User $user = null): ?string
    {
        $panelId = static::panelId($user);

        if (! $panelId) {
            return null;
        }

        return '/'.trim((string) config("staff.panels.{$panelId}.path"), '/');
    }

    public static function homeUrl(?User $user = null): ?string
    {
        $path = static::homePath($user);

        return $path ? url($path) : null;
    }

    public static function loginPath(): string
    {
        $path = trim((string) config('staff.login.path', 'staff'), '/');

        return '/'.$path.'/login';
    }

    public static function loginUrl(): string
    {
        return url(static::loginPath());
    }

    public static function panelLoginPath(string $panelId): string
    {
        $path = trim((string) config("staff.panels.{$panelId}.path", $panelId), '/');

        return '/'.$path.'/login';
    }

    public static function panelLoginUrl(string $panelId): string
    {
        return url(static::panelLoginPath($panelId));
    }

    public static function adminLoginPath(): string
    {
        return static::panelLoginPath('admin');
    }

    public static function adminLoginUrl(): string
    {
        return static::panelLoginUrl('admin');
    }

    public static function adminHomePath(): string
    {
        return '/'.trim((string) config('staff.panels.admin.path', 'admin'), '/');
    }

    public static function canAccessPanel(Panel $panel, ?User $user = null): bool
    {
        $user ??= AdminAccess::user();

        if (! AdminAccess::isStaff($user) || $user === null) {
            return false;
        }

        return static::panelId($user) === $panel->getId();
    }

    public static function dashboardTitle(?User $user = null): string
    {
        $panelId = static::panelId($user);

        return (string) (config("staff.panels.{$panelId}.dashboard_title") ?: 'Dashboard');
    }

    public static function currentPanelId(): ?string
    {
        try {
            return Filament::getCurrentPanel()?->getId();
        } catch (\Throwable) {
            return null;
        }
    }
}
