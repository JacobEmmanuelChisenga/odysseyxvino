<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class PublicCommunityUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'display_name' => $this->customerProfile?->chat_nickname ?? $this->name,
            'bio' => 'Wine enthusiast',
            'posts_count' => $this->when(isset($this->posts_count), $this->posts_count),
        ];
    }
}
