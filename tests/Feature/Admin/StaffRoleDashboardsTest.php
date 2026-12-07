<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\AdminAccess;
use App\Support\StaffAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StaffRoleDashboardsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function roleDashboardProvider(): array
    {
        return [
            'super_admin' => ['super_admin', '/admin', 'Sales overview'],
            'admin' => ['admin', '/admin', 'Sales overview'],
            'operations' => ['operations', '/operations', 'Deliveries overview'],
            'store_staff' => ['store_staff', '/store', 'Catalog overview'],
            'warehouse' => ['warehouse', '/warehouse', 'Warehouse overview'],
            'finance' => ['finance', '/finance', 'Payments overview'],
            'experience_coordinator' => ['experience_coordinator', '/experiences', 'Experiences overview'],
            'moderator' => ['moderator', '/community', 'Community moderation'],
            'chef' => ['chef', '/chef', 'My chef schedule'],
        ];
    }

    #[DataProvider('roleDashboardProvider')]
    public function test_staff_role_can_open_its_panel_dashboard(string $role, string $path, string $see): void
    {
        $user = User::factory()->create([
            'user_type' => 'staff',
            'role' => $role,
            'email' => $role.'@dashboard.test',
            'status' => true,
        ]);

        AdminAccess::flush();

        $this->actingAs($user)
            ->get($path)
            ->assertOk()
            ->assertSee($see);

        $this->assertSame($path, StaffAccess::homePath($user));
    }
}
