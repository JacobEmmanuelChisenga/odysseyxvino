<?php

namespace App\Observers;

use App\Models\User;
use App\Services\Staff\StaffProfileProvisioner;

class StaffUserObserver
{
    public function saved(User $user): void
    {
        app(StaffProfileProvisioner::class)->sync($user);
    }
}
