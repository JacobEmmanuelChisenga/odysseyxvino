<?php

namespace App\Services\Chat;

use App\Models\ChatMessage;
use App\Models\ChatMessageReport;
use App\Models\ChatMute;
use App\Models\ChatRoom;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class ChatService
{
    public function listRooms(): Collection
    {
        return ChatRoom::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function listMessages(int $roomId, int $perPage = 30): LengthAwarePaginator
    {
        $room = ChatRoom::query()->whereKey($roomId)->where('is_active', true)->firstOrFail();

        return ChatMessage::query()
            ->with(['user.customerProfile'])
            ->where('chat_room_id', $room->id)
            ->latest('id')
            ->paginate($perPage);
    }

    public function postMessage(User $user, int $roomId, string $body): ChatMessage
    {
        $this->assertNotMuted($user);

        $room = ChatRoom::query()->whereKey($roomId)->where('is_active', true)->firstOrFail();

        return ChatMessage::query()->create([
            'chat_room_id' => $room->id,
            'user_id' => $user->id,
            'body' => $body,
        ])->load(['user.customerProfile']);
    }

    public function reportMessage(User $user, int $messageId, ?string $reason = null): ChatMessageReport
    {
        $message = ChatMessage::query()->findOrFail($messageId);

        if ($message->user_id === $user->id) {
            throw ValidationException::withMessages([
                'message' => ['You cannot report your own message.'],
            ]);
        }

        return ChatMessageReport::query()->updateOrCreate(
            [
                'chat_message_id' => $message->id,
                'reporter_id' => $user->id,
            ],
            [
                'reason' => $reason,
                'status' => 'pending',
            ],
        );
    }

    private function assertNotMuted(User $user): void
    {
        $mute = ChatMute::query()->where('user_id', $user->id)->first();

        if ($mute && $mute->isActive()) {
            throw ValidationException::withMessages([
                'chat' => ['You are muted from chat.'.($mute->reason ? " Reason: {$mute->reason}" : '')],
            ]);
        }
    }
}
