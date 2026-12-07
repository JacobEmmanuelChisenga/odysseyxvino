<?php

namespace App\Http\Controllers\Api\V1\Community;

use App\Http\Controllers\Controller;
use App\Http\Requests\Community\ReportPostRequest;
use App\Http\Requests\Community\StoreCommentRequest;
use App\Http\Requests\Community\StorePostRequest;
use App\Http\Requests\Community\UpdateCommentRequest;
use App\Http\Requests\Community\UpdatePostRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\PublicCommunityUserResource;
use App\Services\Community\CommunityCommentService;
use App\Services\Community\CommunityPostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommunityPostController extends Controller
{
    public function __construct(
        private readonly CommunityPostService $posts,
        private readonly CommunityCommentService $comments,
    ) {}

    public function feed(Request $request): JsonResponse
    {
        $roomId = $request->filled('room_id') ? (int) $request->input('room_id') : null;
        $userId = $request->filled('user_id') ? (int) $request->input('user_id') : null;
        $perPage = min((int) $request->input('per_page', 20), 50);

        $paginator = $this->posts->feed($roomId, $userId, $perPage);
        $authUser = $request->user();

        $paginator->getCollection()->transform(function ($post) use ($authUser) {
            $post->liked_by_me = $this->posts->userHasLiked($authUser, $post->id);

            return $post;
        });

        return response()->json(PostResource::collection($paginator)->response()->getData(true));
    }

    public function show(Request $request, int $post): JsonResponse
    {
        $record = $this->posts->show($post);
        $record->liked_by_me = $this->posts->userHasLiked($request->user(), $record->id);

        return response()->json([
            'data' => new PostResource($record),
        ]);
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $post = $this->posts->create(
            $request->user(),
            $request->input('content'),
            $request->input('post_type', 'general'),
            $request->integer('wine_id') ?: null,
            $request->integer('chat_room_id') ?: null,
            $request->file('image'),
        );

        $post->liked_by_me = false;

        return response()->json([
            'message' => 'Post shared with the community.',
            'data' => new PostResource($post),
        ], 201);
    }

    public function update(UpdatePostRequest $request, int $post): JsonResponse
    {
        $record = $this->posts->update(
            $request->user(),
            $post,
            $request->only(['content', 'post_type', 'wine_id']),
            $request->file('image'),
            $request->boolean('remove_image'),
        );

        $record->liked_by_me = $this->posts->userHasLiked($request->user(), $record->id);

        return response()->json([
            'message' => 'Post updated.',
            'data' => new PostResource($record),
        ]);
    }

    public function destroy(Request $request, int $post): JsonResponse
    {
        $this->posts->delete($request->user(), $post);

        return response()->json([
            'message' => 'Post deleted.',
        ]);
    }

    public function toggleLike(Request $request, int $post): JsonResponse
    {
        $result = $this->posts->toggleLike($request->user(), $post);

        return response()->json([
            'message' => $result['liked'] ? 'Post liked.' : 'Like removed.',
            'liked' => $result['liked'],
            'reactions_count' => $result['reactions_count'],
        ]);
    }

    public function report(ReportPostRequest $request, int $post): JsonResponse
    {
        $this->posts->report($request->user(), $post, $request->input('reason'));

        return response()->json([
            'message' => 'Thanks for helping keep the community safe.',
        ]);
    }

    public function comments(int $post): JsonResponse
    {
        $comments = $this->comments->listForPost($post);

        return response()->json([
            'data' => CommentResource::collection($comments),
        ]);
    }

    public function storeComment(StoreCommentRequest $request, int $post): JsonResponse
    {
        $comment = $this->comments->create(
            $request->user(),
            $post,
            $request->input('body'),
            $request->integer('parent_id') ?: null,
        );

        return response()->json([
            'message' => 'Comment posted.',
            'data' => new CommentResource($comment),
        ], 201);
    }

    public function updateComment(UpdateCommentRequest $request, int $comment): JsonResponse
    {
        $record = $this->comments->update(
            $request->user(),
            $comment,
            $request->input('body'),
        );

        return response()->json([
            'message' => 'Comment updated.',
            'data' => new CommentResource($record),
        ]);
    }

    public function destroyComment(Request $request, int $comment): JsonResponse
    {
        $this->comments->delete($request->user(), $comment);

        return response()->json([
            'message' => 'Comment deleted.',
        ]);
    }

    public function showUser(int $user): JsonResponse
    {
        $profile = $this->posts->publicProfile($user);
        $userModel = $profile['user'];
        $userModel->posts_count = $profile['posts_count'];

        return response()->json([
            'data' => new PublicCommunityUserResource($userModel),
        ]);
    }
}
