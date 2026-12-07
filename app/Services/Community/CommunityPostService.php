<?php

namespace App\Services\Community;

use App\Models\ChatMute;
use App\Models\ChatRoom;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\PostReaction;
use App\Models\PostReport;
use App\Models\User;
use App\Models\Wine;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CommunityPostService
{
  public function feed(?int $roomId = null, ?int $userId = null, int $perPage = 20): LengthAwarePaginator
  {
    $query = Post::query()
      ->with([
        'user.customerProfile',
        'wine.brand',
        'wine.images',
        'media',
        'room',
      ])
      ->withCount(['reactions', 'comments'])
      ->where('status', 'active')
      ->latest('id');

    if ($roomId) {
      $query->where('chat_room_id', $roomId);
    }

    if ($userId) {
      $query->where('user_id', $userId);
    }

    return $query->paginate($perPage);
  }

  public function show(int $postId): Post
  {
    return Post::query()
      ->with([
        'user.customerProfile',
        'wine.brand',
        'wine.images',
        'media',
        'room',
      ])
      ->withCount(['reactions', 'comments'])
      ->where('status', 'active')
      ->findOrFail($postId);
  }

  public function create(
    User $user,
    ?string $content,
    string $postType,
    ?int $wineId = null,
    ?int $roomId = null,
    ?UploadedFile $image = null,
  ): Post {
    $this->assertNotMuted($user);

    if (! $content && ! $image) {
      throw ValidationException::withMessages([
        'content' => ['Write something or add a photo to post.'],
      ]);
    }

    if ($wineId) {
      Wine::query()->whereKey($wineId)->where('status', true)->firstOrFail();
    }

    if ($roomId) {
      ChatRoom::query()->whereKey($roomId)->where('is_active', true)->firstOrFail();
    }

    return DB::transaction(function () use ($user, $content, $postType, $wineId, $roomId, $image) {
      $post = Post::query()->create([
        'user_id' => $user->id,
        'content' => $content,
        'wine_id' => $wineId,
        'chat_room_id' => $roomId,
        'post_type' => $postType,
        'status' => 'active',
      ]);

      if ($image) {
        $path = $image->store('community/posts', 'public');
        PostMedia::query()->create([
          'post_id' => $post->id,
          'image_path' => $path,
        ]);
      }

      return $post->load([
        'user.customerProfile',
        'wine.brand',
        'wine.images',
        'media',
        'room',
      ])->loadCount(['reactions', 'comments']);
    });
  }

  public function update(
    User $user,
    int $postId,
    array $attributes,
    ?UploadedFile $image = null,
    bool $removeImage = false,
  ): Post {
    $post = Post::query()->where('status', 'active')->findOrFail($postId);
    $this->assertOwner($user, $post);

    $wineId = array_key_exists('wine_id', $attributes) ? $attributes['wine_id'] : $post->wine_id;
    if ($wineId) {
      Wine::query()->whereKey($wineId)->where('status', true)->firstOrFail();
    }

    $content = array_key_exists('content', $attributes) ? $attributes['content'] : $post->content;
    $willHaveMedia = $post->media()->exists();

    if ($removeImage) {
      $willHaveMedia = false;
    }

    if ($image) {
      $willHaveMedia = true;
    }

    if (! $content && ! $willHaveMedia) {
      throw ValidationException::withMessages([
        'content' => ['Write something or keep a photo on your post.'],
      ]);
    }

    return DB::transaction(function () use ($post, $attributes, $content, $image, $removeImage) {
      $updates = [];

      if (array_key_exists('content', $attributes)) {
        $updates['content'] = $content;
      }

      if (array_key_exists('post_type', $attributes) && $attributes['post_type']) {
        $updates['post_type'] = $attributes['post_type'];
      }

      if (array_key_exists('wine_id', $attributes)) {
        $updates['wine_id'] = $attributes['wine_id'];
      }

      if ($updates !== []) {
        $post->update($updates);
      }

      if ($removeImage) {
        $this->deletePostMedia($post);
      }

      if ($image) {
        $this->deletePostMedia($post);
        $path = $image->store('community/posts', 'public');
        PostMedia::query()->create([
          'post_id' => $post->id,
          'image_path' => $path,
        ]);
      }

      return $post->load([
        'user.customerProfile',
        'wine.brand',
        'wine.images',
        'media',
        'room',
      ])->loadCount(['reactions', 'comments']);
    });
  }

  public function delete(User $user, int $postId): void
  {
    $post = Post::query()->where('status', 'active')->findOrFail($postId);
    $this->assertOwner($user, $post);

    DB::transaction(function () use ($post) {
      $this->deletePostMedia($post);
      $post->delete();
    });
  }

  public function toggleLike(User $user, int $postId): array
  {
    $post = Post::query()->where('status', 'active')->findOrFail($postId);

    $existing = PostReaction::query()
      ->where('post_id', $post->id)
      ->where('user_id', $user->id)
      ->where('type', 'like')
      ->first();

    if ($existing) {
      $existing->delete();
      $liked = false;
    } else {
      PostReaction::query()->create([
        'post_id' => $post->id,
        'user_id' => $user->id,
        'type' => 'like',
      ]);
      $liked = true;
    }

    $count = PostReaction::query()->where('post_id', $post->id)->where('type', 'like')->count();

    return ['liked' => $liked, 'reactions_count' => $count];
  }

  public function report(User $user, int $postId, ?string $reason = null): PostReport
  {
    $post = Post::query()->findOrFail($postId);

    if ($post->user_id === $user->id) {
      throw ValidationException::withMessages([
        'post' => ['You cannot report your own post.'],
      ]);
    }

    return PostReport::query()->updateOrCreate(
      [
        'post_id' => $post->id,
        'reporter_id' => $user->id,
      ],
      [
        'reason' => $reason,
        'status' => 'pending',
      ],
    );
  }

  public function userHasLiked(?User $user, int $postId): bool
  {
    if (! $user) {
      return false;
    }

    return PostReaction::query()
      ->where('post_id', $postId)
      ->where('user_id', $user->id)
      ->where('type', 'like')
      ->exists();
  }

  public function publicProfile(int $userId): array
  {
    $user = User::query()
      ->with('customerProfile')
      ->where('user_type', 'customer')
      ->findOrFail($userId);

    $postsCount = Post::query()
      ->where('user_id', $user->id)
      ->where('status', 'active')
      ->count();

    return [
      'user' => $user,
      'posts_count' => $postsCount,
    ];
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

  private function assertOwner(User $user, Post $post): void
  {
    if ($post->user_id !== $user->id) {
      throw ValidationException::withMessages([
        'post' => ['You can only change your own posts.'],
      ]);
    }
  }

  public function deletePostMedia(Post $post): void
  {
    $post->loadMissing('media');

    foreach ($post->media as $media) {
      if ($media->image_path) {
        Storage::disk('public')->delete($media->image_path);
      }
      $media->delete();
    }
  }
}
