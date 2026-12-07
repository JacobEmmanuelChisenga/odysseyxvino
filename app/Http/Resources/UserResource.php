<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'user_type' => $this->user_type,
            'status' => $this->status,
            'profile' => $this->whenLoaded('customerProfile', function () {
                return [
                    'date_of_birth' => optional($this->customerProfile?->date_of_birth)?->toDateString(),
                    'age_verified' => (bool) $this->customerProfile?->age_verified,
                    'chat_nickname' => $this->customerProfile?->chat_nickname,
                    'marketing_consent' => (bool) $this->customerProfile?->marketing_consent,
                ];
            }),
            'created_at' => optional($this->created_at)?->toIso8601String(),
        ];
    }
}
