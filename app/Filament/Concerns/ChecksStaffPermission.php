<?php

namespace App\Filament\Concerns;

use App\Support\AdminAccess;

trait ChecksStaffPermission
{
    public static function canAccess(): bool
    {
        return static::hasStaffPermission();
    }

    public static function canViewAny(): bool
    {
        return static::hasStaffPermission();
    }

    protected static function hasStaffPermission(): bool
    {
        $permission = static::$staffPermission ?? null;

        if ($permission === null) {
            return AdminAccess::isSuperAdmin();
        }

        return AdminAccess::can($permission);
    }
}
