<?php

namespace App\Services\Community;

use App\Models\ChatMute;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class CommunityCommentService
{
  public function listForPost(int $postId): Collection
  {
    Post::query()->where('status', 'active')->findOrFail($postId);

    return Comment::query()
      ->with(['user.customerProfile', 'replies.user.customerProfile'])
      ->where('post_id', $postId)
      ->whereNull('parent_id')
      ->orderBy('id')
      ->get();
  }

  public function create(User $user, int $postId, string $body, ?int $parentId = null): Comment
  {
    $this->assertNotMuted($user);

    $post = Post::query()->where('status', 'active')->findOrFail($postId);

    if ($parentId) {
      $parent = Comment::query()
        ->where('post_id', $post->id)
        ->whereNull('parent_id')
        ->findOrFail($parentId);
      $parentId = $parent->id;
    }

    return Comment::query()->create([
      'post_id' => $post->id,
      'user_id' => $user->id,
      'parent_id' => $parentId,
      'body' => $body,
    ])->load(['user.customerProfile']);
  }

  public function update(User $user, int $commentId, string $body): Comment
  {
    $comment = Comment::query()->findOrFail($commentId);
    $this->assertOwner($user, $comment);

    Post::query()->where('status', 'active')->findOrFail($comment->post_id);

    $comment->update(['body' => $body]);

    return $comment->load(['user.customerProfile']);
  }

  public function delete(User $user, int $commentId): void
  {
    $comment = Comment::query()->findOrFail($commentId);
    $this->assertOwner($user, $comment);

    Post::query()->where('status', 'active')->findOrFail($comment->post_id);

    $comment->delete();
  }

  private function assertNotMuted(User $user): void
  {
    $mute = ChatMute::query()->where('user_id', $user->id)->first();

    if ($mute && $mute->isActive()) {
      throw ValidationException::withMessages([
        'community' => ['You are muted from community.'.($mute->reason ? " Reason: {$mute->reason}" : '')],
      ]);
    }
  }

  private function assertOwner(User $user, Comment $comment): void
  {
    if ($comment->user_id !== $user->id) {
      throw ValidationException::withMessages([
        'comment' => ['You can only change your own comments.'],
      ]);
    }
  }
}
