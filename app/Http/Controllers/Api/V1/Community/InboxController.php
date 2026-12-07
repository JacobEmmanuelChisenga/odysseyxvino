<?php

namespace App\Http\Controllers\Api\V1\Community;

use App\Http\Controllers\Controller;
use App\Http\Requests\Community\StoreConversationMessageRequest;
use App\Http\Resources\ConversationMessageResource;
use App\Http\Resources\ConversationResource;
use App\Services\Community\InboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InboxController extends Controller
{
    public function __construct(private readonly InboxService $inbox) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $rows = $this->inbox->listConversations($user);

        return response()->json([
            'data' => ConversationResource::collection($rows),
            'meta' => [
                'unread_count' => $this->inbox->unreadConversationCount($user),
            ],
        ]);
    }

    public function openWithUser(Request $request, int $user): JsonResponse
    {
        $conversation = $this->inbox->openWithUser($request->user(), $user);

        $participant = $conversation->participants
            ->firstWhere('user_id', $request->user()->id);

        return response()->json([
            'data' => new ConversationResource($participant),
        ]);
    }

    public function messages(Request $request, int $conversation): JsonResponse
    {
        $paginator = $this->inbox->listMessages(
            $request->user(),
            $conversation,
            min((int) $request->input('per_page', 40), 100),
        );

        return response()->json(
            ConversationMessageResource::collection($paginator)->response()->getData(true),
        );
    }

    public function storeMessage(
        StoreConversationMessageRequest $request,
        int $conversation,
    ): JsonResponse {
        $message = $this->inbox->sendMessage(
            $request->user(),
            $conversation,
            $request->input('body'),
            $request->file('image'),
        );

        return response()->json([
            'message' => 'Message sent.',
            'data' => new ConversationMessageResource($message),
        ], 201);
    }
}
