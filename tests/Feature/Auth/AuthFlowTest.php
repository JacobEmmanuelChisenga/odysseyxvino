<?php

namespace Tests\Feature\Auth;

use App\Models\CustomerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_otp_can_be_requested(): void
    {
        $response = $this->postJson('/api/v1/auth/otp/request', [
            'phone' => '0977123456',
        ]);

        $response->assertOk()->assertJson([
            'message' => 'OTP sent successfully.',
        ]);

        $this->assertTrue(Cache::has('otp:register:260977123456'));
    }

    public function test_user_can_register_with_valid_otp_and_adult_dob(): void
    {
        $phone = '260977123456';
        $this->seedOtp($phone, 'register', '123456');

        $response = $this->postJson('/api/v1/auth/register', [
            'phone' => '0977123456',
            'otp' => '123456',
            'name' => 'Jane Mwansa',
            'date_of_birth' => now()->subYears(25)->toDateString(),
            'pin' => '4321',
            'pin_confirmation' => '4321',
            'accept_terms' => true,
            'accept_privacy' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.name', 'Jane Mwansa')
            ->assertJsonPath('user.phone', $phone)
            ->assertJsonStructure(['token', 'user' => ['profile' => ['chat_nickname', 'age_verified']]]);

        $this->assertDatabaseHas('users', ['phone' => $phone, 'user_type' => 'customer']);
        $this->assertDatabaseHas('customer_profiles', [
            'age_verified' => 1,
        ]);
        $this->assertNotNull(CustomerProfile::query()->where('user_id', $response->json('user.id'))->value('chat_nickname'));
    }

    public function test_registration_requires_legal_consent(): void
    {
        $phone = '260977888777';
        $this->seedOtp($phone, 'register', '654321');

        $this->postJson('/api/v1/auth/register', [
            'phone' => $phone,
            'otp' => '654321',
            'name' => 'No Consent',
            'date_of_birth' => now()->subYears(22)->toDateString(),
            'pin' => '4321',
            'pin_confirmation' => '4321',
        ])->assertStatus(422)->assertJsonValidationErrors(['accept_terms', 'accept_privacy']);
    }

    public function test_under_18_registration_is_rejected(): void
    {
        $phone = '260977111111';
        $this->seedOtp($phone, 'register', '111111');

        $response = $this->postJson('/api/v1/auth/register', [
            'phone' => $phone,
            'otp' => '111111',
            'name' => 'Young User',
            'date_of_birth' => now()->subYears(16)->toDateString(),
            'pin' => '1234',
            'pin_confirmation' => '1234',
            'accept_terms' => true,
            'accept_privacy' => true,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['date_of_birth']);
        $this->assertDatabaseMissing('users', ['phone' => $phone]);
    }

    public function test_user_can_login_with_pin(): void
    {
        $user = User::factory()->create([
            'phone' => '260977222222',
            'pin' => '1234',
        ]);

        CustomerProfile::query()->create([
            'user_id' => $user->id,
            'date_of_birth' => now()->subYears(30)->toDateString(),
            'age_verified' => true,
            'chat_nickname' => 'CrimsonGlass',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'phone' => '0977222222',
            'pin' => '1234',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['token']);
    }

    public function test_account_locks_after_five_failed_pin_attempts(): void
    {
        $user = User::factory()->create([
            'phone' => '260977333333',
            'pin' => '1234',
            'failed_pin_attempts' => 0,
            'pin_locked_until' => null,
        ]);

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'phone' => $user->phone,
                'pin' => '9999',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', [
            'phone' => $user->phone,
            'pin' => '9999',
        ])->assertStatus(423);

        $user->refresh();
        $this->assertTrue($user->isPinLocked());

        $this->postJson('/api/v1/auth/login', [
            'phone' => $user->phone,
            'pin' => '1234',
        ])->assertStatus(423);
    }

    public function test_user_can_reset_pin_via_otp(): void
    {
        $user = User::factory()->create([
            'phone' => '260977444444',
            'pin' => '1234',
        ]);

        $this->seedOtp($user->phone, 'pin_reset', '654321');

        $this->postJson('/api/v1/auth/pin/reset', [
            'phone' => $user->phone,
            'otp' => '654321',
            'pin' => '5678',
            'pin_confirmation' => '5678',
        ])->assertOk();

        $this->postJson('/api/v1/auth/login', [
            'phone' => $user->phone,
            'pin' => '5678',
        ])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_authenticated_user_can_fetch_me_and_logout(): void
    {
        $user = User::factory()->create([
            'phone' => '260977555555',
            'pin' => '1234',
        ]);

        CustomerProfile::query()->create([
            'user_id' => $user->id,
            'date_of_birth' => now()->subYears(28)->toDateString(),
            'age_verified' => true,
            'chat_nickname' => 'VelvetCork',
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.phone', $user->phone)
            ->assertJsonPath('data.profile.chat_nickname', 'VelvetCork');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Laravel keeps guard user instances across HTTP calls in the same test process.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_registration_skips_otp_when_disabled(): void
    {
        config(['wine.otp.enabled' => false]);

        $phone = '260977666666';

        $response = $this->postJson('/api/v1/auth/register', [
            'phone' => $phone,
            'name' => 'Demo User',
            'date_of_birth' => now()->subYears(25)->toDateString(),
            'pin' => '1234',
            'pin_confirmation' => '1234',
            'accept_terms' => true,
            'accept_privacy' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.phone', $phone)
            ->assertJsonStructure(['token']);
    }

    private function seedOtp(string $phone, string $purpose, string $code): void
    {
        Cache::put("otp:{$purpose}:{$phone}", [
            'code' => $code,
            'attempts' => 0,
        ], 600);
    }
}
