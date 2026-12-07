<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\StaffLogin;
use Database\Seeders\AdminUserSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_sign_in_from_admin_login_page(): void
    {
        $this->seed(AdminUserSeeder::class);

        $this->get('/admin/login')->assertOk();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(StaffLogin::class)
            ->fillForm([
                'email' => 'admin@winedelivery.zm',
                'password' => 'Admin@12345',
            ])
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect('/admin');
    }
}
