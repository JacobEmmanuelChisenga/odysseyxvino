<?php

namespace App\Observers;

use App\Models\User;
use App\Support\AdminAccess;

class GuardsUserRoleObserver
{
    public function updating(User $user): void
    {
        if (! $user->isDirty(['role', 'user_type'])) {
            return;
        }

        $actor = auth()->user();
        $actorForAuth = $actor instanceof User
            ? User::query()->find($actor->id)
            : null;
        $canManageRoles = $actorForAuth instanceof User && AdminAccess::can('system.users', $actorForAuth);

        if ($canManageRoles || ! $actor instanceof User) {
            return;
        }

        $user->role = $user->getOriginal('role');
        $user->user_type = $user->getOriginal('user_type');
    }
}
