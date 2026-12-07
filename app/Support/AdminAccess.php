<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Schema;

class AdminAccess
{
    /** @var array<int, list<string>> */
    private static array $permissionCache = [];

    public static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    public static function isStaff(?User $user = null): bool
    {
        $user ??= static::user();

        return (bool) ($user
            && $user->status
            && $user->user_type === 'staff'
            && filled($user->email));
    }

    public static function isSuperAdmin(?User $user = null): bool
    {
        return static::normalizedRole($user) === 'super_admin' && static::isStaff($user);
    }

    public static function isAdmin(?User $user = null): bool
    {
        $role = static::normalizedRole($user);

        return static::isStaff($user) && in_array($role, ['super_admin', 'admin'], true);
    }

    public static function isDriver(?User $user = null): bool
    {
        return static::normalizedRole($user) === 'driver' && static::isStaff($user);
    }

    public static function isChef(?User $user = null): bool
    {
        return static::normalizedRole($user) === 'chef' && static::isStaff($user);
    }

    /**
     * @param  string|list<string>  $permission
     */
    public static function can(string|array $permission, ?User $user = null): bool
    {
        $user ??= static::user();

        if (! static::isStaff($user) || $user === null) {
            return false;
        }

        if (static::isSuperAdmin($user)) {
            return true;
        }

        $needed = is_array($permission) ? $permission : [$permission];
        $granted = static::permissionsFor($user);

        if (in_array('*', $granted, true)) {
            return true;
        }

        foreach ($needed as $slug) {
            if (in_array($slug, $granted, true)) {
                return true;
            }
        }

        return false;
    }

    public static function normalizedRole(?User $user = null): ?string
    {
        $user ??= static::user();
        $slug = $user?->role;

        if (! filled($slug)) {
            return null;
        }

        $aliases = config('staff.aliases', []);

        return $aliases[$slug] ?? $slug;
    }

    /**
     * @return list<string>
     */
    public static function permissionsFor(User $user): array
    {
        $cacheKey = (int) $user->id;

        if (isset(static::$permissionCache[$cacheKey])) {
            return static::$permissionCache[$cacheKey];
        }

        $fromDatabase = static::permissionsFromDatabase($user);
        $role = static::normalizedRole($user);
        $fromConfig = array_values(config("staff.roles.{$role}.permissions", []));

        if ($fromDatabase !== null && $fromDatabase !== []) {
            return static::$permissionCache[$cacheKey] = $fromDatabase;
        }

        return static::$permissionCache[$cacheKey] = $fromConfig;
    }

    public static function flush(): void
    {
        static::$permissionCache = [];
    }

    /**
     * @return list<string>|null
     */
    private static function permissionsFromDatabase(User $user): ?array
    {
        try {
            if (! Schema::hasTable('role_user') || ! Schema::hasTable('permissions')) {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }

        if (! $user->relationLoaded('roles')) {
            $user->load('roles.permissions');
        }

        if ($user->roles->isEmpty()) {
            return null;
        }

        return $user->roles
            ->flatMap(fn ($role) => $role->permissions->pluck('slug'))
            ->unique()
            ->values()
            ->all();
    }
}
