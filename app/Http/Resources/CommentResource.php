<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Comment */
class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $nickname = $this->whenLoaded('user', function () {
            return $this->user?->customerProfile?->chat_nickname
                ?? $this->user?->name;
        });

        return [
            'id' => $this->id,
            'body' => $this->body,
            'parent_id' => $this->parent_id,
            'author' => $this->whenLoaded('user', fn () => [
                'id' => $this->user?->id,
                'display_name' => $nickname,
            ]),
            'replies' => CommentResource::collection($this->whenLoaded('replies')),
            'created_at' => optional($this->created_at)?->toIso8601String(),
        ];
    }
}
