<?php

namespace Tests\Feature\Community;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ChatRoom;
use App\Models\Country;
use App\Models\Post;
use App\Models\Region;
use App\Models\User;
use App\Models\Wine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommunitySocialTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_read_feed_and_post_detail(): void
    {
        $user = User::factory()->create();
        $post = Post::query()->create([
            'user_id' => $user->id,
            'content' => 'Friday night sorted',
            'post_type' => 'drinking',
            'status' => 'active',
        ]);

        $this->getJson('/api/v1/community/feed')
            ->assertOk()
            ->assertJsonPath('data.0.id', $post->id);

        $this->getJson("/api/v1/community/posts/{$post->id}")
            ->assertOk()
            ->assertJsonPath('data.content', 'Friday night sorted');
    }

    public function test_customer_can_create_post_like_comment_and_report(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $authorToken = $author->createToken('mobile')->plainTextToken;

        $wine = $this->makeWine();
        $room = ChatRoom::query()->create([
            'name' => 'Red Wines',
            'slug' => 'red-wines',
            'description' => 'Red wine talk',
            'is_active' => true,
        ]);

        $create = $this->withToken($authorToken)->postJson('/api/v1/community/posts', [
            'content' => 'Anyone tried this with steak?',
            'post_type' => 'question',
            'wine_id' => $wine->id,
            'chat_room_id' => $room->id,
        ]);

        $create->assertCreated();
        $postId = $create->json('data.id');
        $this->assertSame($author->id, Post::query()->findOrFail($postId)->user_id);

        Sanctum::actingAs($reader);
        $this->postJson("/api/v1/community/posts/{$postId}/like")
            ->assertOk()
            ->assertJsonPath('liked', true);

        $this->postJson("/api/v1/community/posts/{$postId}/comments", [
            'body' => 'Great with grilled beef.',
        ])->assertCreated();

        $this->postJson("/api/v1/community/posts/{$postId}/report", [
            'reason' => 'Spam',
        ])->assertOk();

        $this->getJson("/api/v1/community/posts/{$postId}/comments")
            ->assertOk()
            ->assertJsonPath('data.0.body', 'Great with grilled beef.');
    }

    public function test_customer_can_update_and_delete_own_post(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $token = $author->createToken('mobile')->plainTextToken;

        $post = Post::query()->create([
            'user_id' => $author->id,
            'content' => 'Original text',
            'post_type' => 'drinking',
            'status' => 'active',
        ]);

        $this->withToken($token)
            ->patchJson("/api/v1/community/posts/{$post->id}", [
                'content' => 'Updated text',
                'post_type' => 'recommendation',
            ])
            ->assertOk()
            ->assertJsonPath('data.content', 'Updated text')
            ->assertJsonPath('data.post_type', 'recommendation');

        Sanctum::actingAs($other);
        $this->patchJson("/api/v1/community/posts/{$post->id}", [
            'content' => 'Hijacked',
        ])->assertStatus(422);

        Sanctum::actingAs($author);
        $this->deleteJson("/api/v1/community/posts/{$post->id}")
            ->assertOk();

        $this->getJson("/api/v1/community/posts/{$post->id}")
            ->assertNotFound();
    }

    public function test_customer_can_update_and_delete_own_comment(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $token = $author->createToken('mobile')->plainTextToken;

        $post = Post::query()->create([
            'user_id' => $author->id,
            'content' => 'Cheers',
            'post_type' => 'general',
            'status' => 'active',
        ]);

        $commentId = $this->withToken($token)
            ->postJson("/api/v1/community/posts/{$post->id}/comments", [
                'body' => 'Nice pick',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($token)
            ->patchJson("/api/v1/community/comments/{$commentId}", [
                'body' => 'Great choice',
            ])
            ->assertOk()
            ->assertJsonPath('data.body', 'Great choice');

        Sanctum::actingAs($other);
        $this->patchJson("/api/v1/community/comments/{$commentId}", [
            'body' => 'Hijacked',
        ])->assertStatus(422);

        Sanctum::actingAs($author);
        $this->deleteJson("/api/v1/community/comments/{$commentId}")
            ->assertOk();

        $this->getJson("/api/v1/community/posts/{$post->id}/comments")
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_public_profile_shows_nickname_and_post_count(): void
    {
        $user = User::factory()->create();
        $user->customerProfile()->create([
            'chat_nickname' => 'WineFox',
            'age_verified' => true,
            'marketing_consent' => false,
        ]);

        Post::query()->create([
            'user_id' => $user->id,
            'content' => 'Cheers',
            'post_type' => 'general',
            'status' => 'active',
        ]);

        $this->getJson("/api/v1/community/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.display_name', 'WineFox')
            ->assertJsonPath('data.posts_count', 1);
    }

    private function makeWine(): Wine
    {
        $country = Country::query()->create(['name' => 'South Africa', 'code' => 'ZA']);
        $region = Region::query()->create(['country_id' => $country->id, 'name' => 'Paarl']);
        $brand = Brand::query()->create(['country_id' => $country->id, 'name' => 'Nederburg', 'status' => true]);
        $category = Category::query()->create(['name' => 'Red', 'status' => true]);

        return Wine::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'region_id' => $region->id,
            'name' => 'Nederburg Cabernet',
            'description' => 'Test wine',
            'alcohol_percentage' => 13.5,
            'body' => 'medium',
            'sweetness' => 'dry',
            'status' => true,
            'is_featured' => false,
        ]);
    }
}
