<?php

namespace Tests\Feature\Community;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_message_one_on_one(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        Sanctum::actingAs($alice);
        $open = $this->postJson("/api/v1/inbox/with/{$bob->id}")
            ->assertOk()
            ->json('data.id');

        $this->postJson("/api/v1/inbox/{$open}/messages", [
            'body' => 'What wine are you drinking?',
        ])->assertCreated();

        Sanctum::actingAs($bob);
        $this->getJson("/api/v1/inbox/{$open}/messages")
            ->assertOk()
            ->assertJsonPath('data.0.body', 'What wine are you drinking?');

        Sanctum::actingAs($bob);
        $this->postJson("/api/v1/inbox/{$open}/messages", [
            'body' => 'Cabernet tonight!',
        ])->assertCreated();

        Sanctum::actingAs($alice);
        $this->getJson('/api/v1/inbox')
            ->assertOk()
            ->assertJsonPath('data.0.last_message.body', 'Cabernet tonight!')
            ->assertJsonPath('meta.unread_count', 1)
            ->assertJsonPath('data.0.has_unread', true);
    }

    public function test_users_can_send_photo_in_private_chat(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        Sanctum::actingAs($alice);
        $conversationId = $this->postJson("/api/v1/inbox/with/{$bob->id}")
            ->assertOk()
            ->json('data.id');

        $file = \Illuminate\Http\UploadedFile::fake()->image('wine.jpg');

        $this->postJson("/api/v1/inbox/{$conversationId}/messages", [
            'body' => 'This is what I am drinking tonight',
            'image' => $file,
        ])->assertCreated()
            ->assertJsonPath('data.body', 'This is what I am drinking tonight')
            ->assertJsonPath('data.image_path', fn ($path) => filled($path));

        Sanctum::actingAs($bob);
        $this->getJson("/api/v1/inbox/{$conversationId}/messages")
            ->assertOk()
            ->assertJsonPath('data.0.image_path', fn ($path) => filled($path));
    }

    public function test_user_cannot_message_self(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/inbox/with/{$user->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['user']);
    }
}
