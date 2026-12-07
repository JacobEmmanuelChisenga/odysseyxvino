<?php

namespace App\Http\Controllers\Api\V1\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\ReportChatMessageRequest;
use App\Http\Requests\Chat\StoreChatMessageRequest;
use App\Http\Resources\ChatMessageResource;
use App\Http\Resources\ChatRoomResource;
use App\Services\Chat\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ChatController extends Controller
{
    public function __construct(private readonly ChatService $chat) {}

    public function rooms(): AnonymousResourceCollection
    {
        return ChatRoomResource::collection($this->chat->listRooms());
    }

    public function messages(Request $request, int $room): AnonymousResourceCollection
    {
        return ChatMessageResource::collection(
            $this->chat->listMessages($room, (int) $request->integer('per_page', 30))
        );
    }

    public function storeMessage(StoreChatMessageRequest $request, int $room): JsonResponse
    {
        $message = $this->chat->postMessage(
            $request->user(),
            $room,
            $request->validated('body'),
        );

        return response()->json([
            'message' => 'Message posted.',
            'data' => new ChatMessageResource($message),
        ], 201);
    }

    public function report(ReportChatMessageRequest $request, int $message): JsonResponse
    {
        $report = $this->chat->reportMessage(
            $request->user(),
            $message,
            $request->validated('reason'),
        );

        return response()->json([
            'message' => 'Message reported.',
            'report' => [
                'id' => $report->id,
                'status' => $report->status,
            ],
        ], 201);
    }
}
