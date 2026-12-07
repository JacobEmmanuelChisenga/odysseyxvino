<?php

namespace App\Services\Staff;

use App\Models\Chef;
use App\Models\ChefAvailability;
use App\Models\ChefUnavailability;
use App\Models\ExperienceBooking;
use App\Models\Package;
use App\Models\PackageItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChefAccountLinker
{
    /**
     * Keep chef profile and staff user in sync so the chef can sign in at /chef.
     */
    public function syncStaffAccount(Chef $chef): Chef
    {
        $userId = $chef->user_id;

        if ($userId === null) {
            return $chef;
        }

        /** @var User|null $user */
        $user = User::query()->whereKey($userId)->first();

        if ($user === null) {
            throw ValidationException::withMessages([
                'user_id' => ['Selected staff user was not found.'],
            ]);
        }

        if ($user->user_type !== 'staff' || ! filled($user->email)) {
            throw ValidationException::withMessages([
                'user_id' => ['Chefs must be linked to an active staff user with an email (portal login).'],
            ]);
        }

        if ($user->role !== 'chef') {
            $user->forceFill(['role' => 'chef'])->save();
        }

        Chef::query()
            ->where('user_id', $userId)
            ->whereKeyNot($chef->id)
            ->update(['user_id' => null]);

        if (filled($chef->name) && $user->name !== $chef->name) {
            $user->forceFill(['name' => $chef->name])->save();
        }

        app(StaffProfileProvisioner::class)->sync($user->fresh());

        return $chef->fresh();
    }

    /**
     * Attach staff users to chef profiles by matching display name (idempotent for re-seeds).
     */
    public function linkUnlinkedProfilesByName(): int
    {
        $linked = 0;

        /** @var \Illuminate\Database\Eloquent\Collection<int, Chef> $chefs */
        $chefs = Chef::query()
            ->whereNull('user_id')
            ->orderBy('id')
            ->get();

        foreach ($chefs as $chef) {
            $user = $this->resolveStaffUserForChef($chef);

            if ($user === null) {
                continue;
            }

            $existing = $user->chef;

            if ($existing && $existing->id !== $chef->id) {
                $this->mergeChefProfiles($chef, $existing);
                $linked++;

                continue;
            }

            $chef->forceFill(['user_id' => $user->id])->save();
            $this->syncStaffAccount($chef);
            $linked++;
        }

        return $linked;
    }

    /**
     * Point bookings and related rows at the staff-linked profile, then remove the duplicate.
     */
    public function mergeChefProfiles(Chef $duplicate, Chef $canonical): void
    {
        if ($duplicate->id === $canonical->id) {
            return;
        }

        DB::transaction(function () use ($duplicate, $canonical): void {
            ExperienceBooking::query()->where('chef_id', $duplicate->id)->update(['chef_id' => $canonical->id]);
            Package::query()->where('fixed_chef_id', $duplicate->id)->update(['fixed_chef_id' => $canonical->id]);
            PackageItem::query()->where('chef_id', $duplicate->id)->update(['chef_id' => $canonical->id]);
            ChefAvailability::query()->where('chef_id', $duplicate->id)->update(['chef_id' => $canonical->id]);
            ChefUnavailability::query()->where('chef_id', $duplicate->id)->update(['chef_id' => $canonical->id]);

            if (blank($canonical->bio) && filled($duplicate->bio)) {
                $canonical->forceFill(['bio' => $duplicate->bio])->save();
            }

            if (blank($canonical->photo) && filled($duplicate->photo)) {
                $canonical->forceFill(['photo' => $duplicate->photo])->save();
            }

            $duplicate->delete();
        });

        if ($canonical->user_id) {
            $this->syncStaffAccount($canonical->fresh());
        }
    }

    private function resolveStaffUserForChef(Chef $chef): ?User
    {
        $email = config('staff.demo_chef_emails.'.$chef->name);

        if (filled($email)) {
            $byEmail = User::query()
                ->where('user_type', 'staff')
                ->where('role', 'chef')
                ->where('email', $email)
                ->first();

            if ($byEmail !== null) {
                return $byEmail;
            }
        }

        return User::query()
            ->where('user_type', 'staff')
            ->where('role', 'chef')
            ->where('name', $chef->name)
            ->first();
    }
}