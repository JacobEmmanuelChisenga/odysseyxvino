<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Staff\StaffProfileProvisioner;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [];

        foreach (config('staff.permissions', []) as $slug => $name) {
            $permissions[$slug] = Permission::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name],
            );
        }

        foreach (config('staff.roles', []) as $slug => $roleConfig) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $roleConfig['name'],
                    'description' => $roleConfig['description'] ?? null,
                ],
            );

            $permissionIds = [];
            foreach ($roleConfig['permissions'] ?? [] as $permissionSlug) {
                if ($permissionSlug === '*') {
                    $permissionIds = collect($permissions)->pluck('id')->all();
                    break;
                }

                if (isset($permissions[$permissionSlug])) {
                    $permissionIds[] = $permissions[$permissionSlug]->id;
                }
            }

            $role->permissions()->sync($permissionIds);
        }

        $provisioner = app(StaffProfileProvisioner::class);

        User::query()
            ->where('user_type', 'staff')
            ->whereNotNull('role')
            ->each(fn (User $user) => $provisioner->sync($user));
    }
}
