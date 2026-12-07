<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ChatMessage */
class ChatMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $nickname = $this->whenLoaded('user', function () {
            return $this->user?->customerProfile?->chat_nickname
                ?? $this->user?->name;
        });

        return [
            'id' => $this->id,
            'chat_room_id' => $this->chat_room_id,
            'body' => $this->body,
            'author' => $this->whenLoaded('user', fn () => [
                'id' => $this->user?->id,
                'display_name' => $nickname,
            ]),
            'created_at' => optional($this->created_at)?->toIso8601String(),
        ];
    }
}
