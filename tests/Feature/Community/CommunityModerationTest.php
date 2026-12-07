<?php

namespace Tests\Feature\Community;

use App\Models\Post;
use App\Models\PostMedia;
use App\Models\PostReport;
use App\Models\User;
use App\Services\Community\CommunityModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_moderator_can_hide_restore_and_delete_posts(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $post = Post::query()->create([
            'user_id' => $user->id,
            'content' => 'Needs review',
            'post_type' => 'general',
            'status' => 'active',
        ]);

        PostMedia::query()->create([
            'post_id' => $post->id,
            'image_path' => 'community/posts/test.jpg',
        ]);

        Storage::disk('public')->put('community/posts/test.jpg', 'image');

        $service = app(CommunityModerationService::class);

        $service->removePost($post->id);
        $this->assertSame('removed', $post->fresh()->status);
        $this->getJson('/api/v1/community/feed')->assertOk()->assertJsonCount(0, 'data');

        $service->restorePost($post->id);
        $this->assertSame('active', $post->fresh()->status);
        $this->getJson('/api/v1/community/feed')->assertOk()->assertJsonCount(1, 'data');

        $service->deletePost($post->id);
        $this->assertSoftDeleted('posts', ['id' => $post->id]);
        $this->assertDatabaseMissing('post_media', ['post_id' => $post->id]);
        Storage::disk('public')->assertMissing('community/posts/test.jpg');
    }

    public function test_moderator_can_action_post_reports(): void
    {
        $author = User::factory()->create();
        $reporter = User::factory()->create();

        $post = Post::query()->create([
            'user_id' => $author->id,
            'content' => 'Spam offer',
            'post_type' => 'general',
            'status' => 'active',
        ]);

        $report = PostReport::query()->create([
            'post_id' => $post->id,
            'reporter_id' => $reporter->id,
            'reason' => 'Spam',
            'status' => 'pending',
        ]);

        $service = app(CommunityModerationService::class);
        $service->actionReport($report);

        $this->assertSame('actioned', $report->fresh()->status);
        $this->assertSame('removed', $post->fresh()->status);
    }
}
