<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class LencoCollectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('lenco.mock_mode', true);
        Config::set('lenco.currency', 'ZMW');
    }

    public function test_authenticated_user_can_request_mock_lenco_collection(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/payments/collections/request', [
            'phone' => '0977123456',
            'amount' => 150,
            'payment_method' => 'mtn_momo',
            'payer_message' => 'Test wine order',
        ]);

        $response->assertCreated()
            ->assertJsonPath('payment.status', 'pending')
            ->assertJsonPath('payment.mock', true)
            ->assertJsonPath('payment.currency', 'ZMW')
            ->assertJsonPath('payment.phone', '0977123456')
            ->assertJsonStructure([
                'payment' => [
                    'transaction_reference',
                    'external_id',
                    'instructions',
                ],
            ]);

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'payment_method' => 'mtn_momo',
            'status' => 'pending',
            'phone' => '0977123456',
        ]);
    }

    public function test_airtel_money_collection_uses_lenco_with_airtel_operator(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/payments/collections/request', [
            'phone' => '0977665544',
            'amount' => 200,
            'payment_method' => 'airtel_money',
        ]);

        $response->assertCreated()
            ->assertJsonPath('payment.payment_method', 'airtel_money')
            ->assertJsonPath('payment.provider', 'lenco');

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'payment_method' => 'airtel_money',
            'provider' => 'lenco',
        ]);
    }

    public function test_mock_payment_can_be_approved_and_status_polled(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $create = $this->withToken($token)->postJson('/api/v1/payments/collections/request', [
            'phone' => '260977000111',
            'amount' => 75.5,
        ])->assertCreated();

        $reference = $create->json('payment.transaction_reference');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->postJson("/api/v1/payments/collections/{$reference}/mock-resolve", [
                'result' => 'successful',
            ])
            ->assertOk()
            ->assertJsonPath('payment.status', 'successful');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson("/api/v1/payments/collections/{$reference}/status")
            ->assertOk()
            ->assertJsonPath('data.status', 'successful');
    }

    public function test_mock_payment_can_be_failed(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $create = $this->withToken($token)->postJson('/api/v1/payments/collections/request', [
            'phone' => '260977000222',
            'amount' => 40,
        ])->assertCreated();

        $reference = $create->json('payment.transaction_reference');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->postJson("/api/v1/payments/collections/{$reference}/mock-resolve", [
                'result' => 'failed',
            ])
            ->assertOk()
            ->assertJsonPath('payment.status', 'failed');
    }

    public function test_duplicate_idempotency_key_returns_same_payment(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $key = 'pay_test_key_'.uniqid();

        $first = $this->withToken($token)->postJson('/api/v1/payments/collections/request', [
            'phone' => '0977123456',
            'amount' => 99,
            'payment_method' => 'mtn_momo',
            'idempotency_key' => $key,
        ])->assertCreated();

        $second = $this->withToken($token)->postJson('/api/v1/payments/collections/request', [
            'phone' => '0977123456',
            'amount' => 99,
            'payment_method' => 'mtn_momo',
            'idempotency_key' => $key,
        ])->assertCreated();

        $this->assertSame(
            $first->json('payment.transaction_reference'),
            $second->json('payment.transaction_reference'),
        );
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_collection_request_requires_authentication(): void
    {
        $this->postJson('/api/v1/payments/collections/request', [
            'phone' => '260977000333',
            'amount' => 10,
        ])->assertUnauthorized();
    }
}