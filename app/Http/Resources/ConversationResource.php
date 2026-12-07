<?php

namespace App\Http\Resources;

use App\Services\Community\InboxService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ConversationParticipant */
class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $conversation = $this->conversation;
        $other = $conversation?->participants
            ?->first(fn ($row) => $row->user_id !== $request->user()?->id)
            ?->user;

        $lastMessage = $conversation?->messages?->first();

        return [
            'id' => $conversation?->id,
            'other_user' => $other ? [
                'id' => $other->id,
                'display_name' => $other->customerProfile?->chat_nickname ?? $other->name,
            ] : null,
            'last_message' => $lastMessage ? [
                'body' => $lastMessage->body,
                'image_path' => $lastMessage->image_path,
                'created_at' => optional($lastMessage->created_at)?->toIso8601String(),
                'author_id' => $lastMessage->user_id,
            ] : null,
            'last_message_at' => optional($conversation?->last_message_at)?->toIso8601String(),
            'has_unread' => app(InboxService::class)->participantHasUnread($this->resource, $request->user()),
        ];
    }
}
