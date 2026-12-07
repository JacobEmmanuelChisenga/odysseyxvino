<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_is_available(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    public function test_staff_admin_can_access_dashboard(): void
    {
        $admin = User::factory()->staffAdmin()->create([
            'email' => 'admin@winedelivery.zm',
            'password' => 'Admin@12345',
            'status' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();
    }

    public function test_customer_cannot_access_admin_panel(): void
    {
        $customer = User::factory()->create([
            'user_type' => 'customer',
            'role' => null,
            'email' => 'customer@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($customer)
            ->get('/admin')
            ->assertForbidden();
    }
}
