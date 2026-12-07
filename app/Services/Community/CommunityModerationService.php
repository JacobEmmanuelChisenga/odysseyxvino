<?php

namespace App\Services\Community;

use App\Models\Comment;
use App\Models\Post;
use App\Models\PostReport;
use Illuminate\Support\Facades\DB;

class CommunityModerationService
{
    public function __construct(
        private readonly CommunityPostService $posts,
    ) {}

    public function removePost(int $postId): Post
    {
        $post = Post::query()->findOrFail($postId);

        $post->update(['status' => 'removed']);

        return $post->fresh();
    }

    public function restorePost(int $postId): Post
    {
        $post = Post::withTrashed()->findOrFail($postId);

        if ($post->trashed()) {
            $post->restore();
        }

        $post->update(['status' => 'active']);

        return $post->fresh();
    }

    public function deletePost(int $postId): void
    {
        $post = Post::withTrashed()->findOrFail($postId);

        DB::transaction(function () use ($post) {
            $this->posts->deletePostMedia($post);
            if (! $post->trashed()) {
                $post->delete();
            }
        });
    }

    public function deleteComment(int $commentId): void
    {
        $comment = Comment::withTrashed()->findOrFail($commentId);

        if (! $comment->trashed()) {
            $comment->delete();
        }
    }

    public function dismissReport(PostReport $report): PostReport
    {
        $report->update(['status' => 'dismissed']);

        return $report->fresh();
    }

    public function actionReport(PostReport $report, bool $removePost = true): PostReport
    {
        if ($removePost) {
            $this->removePost($report->post_id);
        }

        $report->update(['status' => 'actioned']);

        return $report->fresh();
    }

    public function actionReportAndDelete(PostReport $report): PostReport
    {
        $this->deletePost($report->post_id);

        $report->update(['status' => 'actioned']);

        return $report->fresh();
    }
}
