<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\StaffLogin;
use App\Models\User;
use App\Support\StaffAccess;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StaffLoginEntryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('staff'));
    }

    public function test_shared_staff_login_page_is_available(): void
    {
        $this->get(StaffAccess::loginPath())
            ->assertOk()
            ->assertSee('Staff portal')
            ->assertSee('Welcome back');
    }

    public function test_driver_sign_in_redirects_to_driver_portal(): void
    {
        $driver = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'driver',
            'email' => 'driver-login@odysseyxvino.test',
            'password' => 'Staff@12345',
            'status' => true,
        ]);

        Livewire::test(StaffLogin::class)
            ->fillForm([
                'email' => $driver->email,
                'password' => 'Staff@12345',
            ])
            ->call('authenticate')
            ->assertRedirect('/driver');

        $this->assertAuthenticatedAs($driver);
    }

    public function test_operations_sign_in_redirects_to_operations_portal(): void
    {
        $operations = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'operations',
            'email' => 'ops-login@odysseyxvino.test',
            'password' => 'Staff@12345',
            'status' => true,
        ]);

        Livewire::test(StaffLogin::class)
            ->fillForm([
                'email' => $operations->email,
                'password' => 'Staff@12345',
            ])
            ->call('authenticate')
            ->assertRedirect('/operations');

        $this->assertAuthenticatedAs($operations);
    }
}
