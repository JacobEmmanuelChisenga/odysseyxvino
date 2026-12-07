<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_staff_portal_at_root(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Odyssey X Vino')
            ->assertSee('Staff Portal')
            ->assertSee('Staff sign in')
            ->assertSee('Admin sign in')
            ->assertSee('Admin portal')
            ->assertSee('/staff/login', false)
            ->assertSee('/admin/login', false);
    }

    public function test_portal_links_to_staff_and_admin_logins(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.url('/staff/login').'"', false)
            ->assertSee('href="'.url('/admin/login').'"', false);
    }

    public function test_authenticated_staff_are_redirected_to_their_portal(): void
    {
        $admin = User::factory()->staffAdmin()->create([
            'status' => true,
        ]);

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect('/admin');

        $driver = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'driver',
            'email' => 'driver-home@winedelivery.zm',
            'status' => true,
        ]);

        $this->actingAs($driver)
            ->get('/')
            ->assertRedirect('/driver');
    }

    public function test_customers_see_portal_without_auto_redirect(): void
    {
        $customer = User::factory()->create([
            'user_type' => 'customer',
            'role' => null,
        ]);

        $this->actingAs($customer)
            ->get('/')
            ->assertOk()
            ->assertSee('customer account');
    }
}
