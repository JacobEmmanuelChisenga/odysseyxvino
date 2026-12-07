<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\StaffProfile;
use App\Filament\Pages\StaffSettings;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffSettingsPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_staff_role_can_open_profile_settings(): void
    {
        $roles = [
            'super_admin' => '/admin/account',
            'admin' => '/admin/account',
            'operations' => '/operations/account',
            'store_staff' => '/store/account',
            'warehouse' => '/warehouse/account',
            'finance' => '/finance/account',
            'experience_coordinator' => '/experiences/account',
            'moderator' => '/community/account',
            'driver' => '/driver/account',
            'chef' => '/chef/account',
        ];

        foreach ($roles as $role => $url) {
            $this->flushSession();

            $user = User::factory()->create([
                'user_type' => 'staff',
                'role' => $role,
                'email' => "{$role}@odysseyxvino.test",
                'status' => true,
            ]);

            $this->actingAs($user)
                ->get($url)
                ->assertOk();

            $this->assertTrue(StaffProfile::canAccess());
        }
    }

    public function test_app_settings_visibility_by_role(): void
    {
        Setting::query()->updateOrCreate(
            ['key' => 'app.currency'],
            ['value' => 'ZMW', 'type' => 'text'],
        );

        $allowed = [
            'super_admin' => '/admin/app-settings',
            'operations' => '/operations/app-settings',
            'moderator' => '/community/app-settings',
        ];

        foreach ($allowed as $role => $url) {
            $this->flushSession();

            $user = User::factory()->create([
                'user_type' => 'staff',
                'role' => $role,
                'email' => "{$role}-settings@odysseyxvino.test",
                'status' => true,
            ]);

            $this->actingAs($user)->get($url)->assertOk();
            $this->assertTrue(StaffSettings::canAccess());
        }

        $denied = [
            'warehouse' => '/warehouse/app-settings',
            'driver' => '/driver/app-settings',
            'chef' => '/chef/app-settings',
        ];

        foreach ($denied as $role => $url) {
            $this->flushSession();

            $user = User::factory()->create([
                'user_type' => 'staff',
                'role' => $role,
                'email' => "{$role}-denied@odysseyxvino.test",
                'status' => true,
            ]);

            $this->actingAs($user)->get($url)->assertForbidden();
        }
    }
}
