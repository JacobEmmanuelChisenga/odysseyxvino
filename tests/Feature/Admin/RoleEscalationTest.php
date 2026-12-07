<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\StaffProfile;
use App\Filament\Resources\Users\UserResource;
use App\Models\Chef;
use App\Models\User;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoleEscalationTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_change_role_via_direct_model_update(): void
    {
        $operations = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'operations',
            'email' => 'ops-role@odysseyxvino.test',
            'status' => true,
        ]);

        $this->actingAs($operations);

        $operations->role = 'super_admin';
        $operations->save();

        $this->assertSame('operations', $operations->fresh()->role);
    }

    public function test_super_admin_can_change_role_via_model_update(): void
    {
        $target = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'store_staff',
            'email' => 'target-role@odysseyxvino.test',
            'status' => true,
        ]);

        $super = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'super_admin',
            'email' => 'super-role@odysseyxvino.test',
            'status' => true,
        ]);

        $this->actingAs($super);

        $target->role = 'operations';
        $target->save();

        $this->assertSame('operations', $target->fresh()->role);
    }

    public function test_staff_profile_save_does_not_change_role(): void
    {
        $chef = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'chef',
            'email' => 'chef-role@odysseyxvino.test',
            'status' => true,
        ]);

        Chef::query()->firstOrCreate(
            ['user_id' => $chef->id],
            ['name' => $chef->name, 'status' => 'available', 'travel_buffer_minutes' => 60],
        );

        $this->actingAs($chef);

        Livewire::test(StaffProfile::class)
            ->set('data.name', 'Updated Chef Name')
            ->set('data.phone', '260977000222')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('chef', $chef->fresh()->role);
        $this->assertSame('Updated Chef Name', $chef->fresh()->name);
    }

    public function test_regular_admin_cannot_access_user_management(): void
    {
        $admin = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'admin',
            'email' => 'admin-role@odysseyxvino.test',
            'status' => true,
        ]);

        $this->actingAs($admin);

        $this->assertTrue(AdminAccess::isAdmin());
        $this->assertFalse(UserResource::canAccess());
    }

    public function test_operations_cannot_open_user_edit_page(): void
    {
        $target = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'driver',
            'email' => 'driver-target@odysseyxvino.test',
            'status' => true,
        ]);

        $operations = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'operations',
            'email' => 'ops-target@odysseyxvino.test',
            'status' => true,
        ]);

        $this->actingAs($operations)
            ->get('/admin/users/'.$target->id.'/edit')
            ->assertForbidden();
    }
}
