<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_subpages_show_back_to_dashboard_link(): void
    {
        $staff = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'store_staff',
            'email' => 'store-nav@test.zm',
            'status' => true,
        ]);

        AdminAccess::flush();

        $this->actingAs($staff)
            ->get('/store/account')
            ->assertOk()
            ->assertSee('Back to Dashboard');

        $this->actingAs($staff)
            ->get('/store')
            ->assertOk()
            ->assertDontSee('Back to Dashboard');
    }

    public function test_driver_subpages_show_back_to_home_link(): void
    {
        $driver = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'driver',
            'email' => 'driver-nav@test.zm',
            'status' => true,
        ]);

        AdminAccess::flush();

        $this->actingAs($driver)
            ->get('/driver/today')
            ->assertOk()
            ->assertSee('Back to Home');

        $this->actingAs($driver)
            ->get('/driver')
            ->assertOk()
            ->assertDontSee('Back to Home');
    }

    public function test_staff_login_shows_back_to_home_link(): void
    {
        $this->get('/staff/login')
            ->assertOk()
            ->assertSee('Back to Home')
            ->assertSee('Back to Odyssey X Vino home');
    }

    public function test_operations_dashboard_loads_without_missing_wine_routes(): void
    {
        $ops = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'operations',
            'email' => 'ops-dashboard@test.zm',
            'status' => true,
        ]);

        AdminAccess::flush();

        $this->actingAs($ops)
            ->get('/operations')
            ->assertOk()
            ->assertSee('Deliveries overview');
    }
}
