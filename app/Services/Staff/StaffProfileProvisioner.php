<?php

namespace App\Services\Staff;

use App\Models\Chef;
use App\Models\DeliveryDriver;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminAccess;
use Illuminate\Support\Facades\Schema;

class StaffProfileProvisioner
{
    public function sync(User $user): void
    {
        if ($user->user_type !== 'staff' || ! filled($user->role)) {
            $this->detachRoles($user);

            return;
        }

        $this->syncPrimaryRole($user);

        $normalized = AdminAccess::normalizedRole($user);

        if (in_array($normalized, ['driver'], true)) {
            DeliveryDriver::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'status' => 'available',
                    'vehicle_type' => 'motorcycle',
                ],
            );
        }

        if ($normalized === 'chef') {
            Chef::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => $user->name,
                    'status' => 'available',
                    'travel_buffer_minutes' => 60,
                ],
            );
        }
    }

    private function syncPrimaryRole(User $user): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('role_user')) {
            return;
        }

        $slug = AdminAccess::normalizedRole($user);
        if (! $slug) {
            $this->detachRoles($user);

            return;
        }

        $role = Role::query()->where('slug', $slug)->first();
        if (! $role) {
            return;
        }

        $user->roles()->sync([$role->id]);
    }

    private function detachRoles(User $user): void
    {
        if (! Schema::hasTable('role_user')) {
            return;
        }

        $user->roles()->sync([]);
    }
}
