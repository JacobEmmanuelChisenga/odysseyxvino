<?php

namespace Tests\Feature\Customers;

use App\Models\CustomerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_delete_account_with_pin(): void
    {
        $user = User::factory()->create([
            'phone' => '260977333444',
            'pin' => '4321',
            'user_type' => 'customer',
        ]);

        CustomerProfile::query()->create([
            'user_id' => $user->id,
            'date_of_birth' => now()->subYears(25)->toDateString(),
            'age_verified' => true,
            'chat_nickname' => 'picker_leaf_1',
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)
            ->deleteJson('/api/v1/auth/account', [
                'pin' => '4321',
                'confirm' => true,
            ])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Deleted account',
            'status' => 0,
        ]);

        $this->assertNotNull(User::withTrashed()->find($user->id)?->deleted_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'customer.account_deleted',
            'auditable_id' => $user->id,
        ]);
    }

    public function test_deletion_requires_correct_pin(): void
    {
        $user = User::factory()->create([
            'phone' => '260977333555',
            'pin' => '4321',
            'user_type' => 'customer',
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)
            ->deleteJson('/api/v1/auth/account', [
                'pin' => '9999',
                'confirm' => true,
            ])
            ->assertStatus(422);
    }
}