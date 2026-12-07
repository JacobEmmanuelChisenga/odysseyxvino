<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Post */
class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $nickname = $this->whenLoaded('user', function () {
            return $this->user?->customerProfile?->chat_nickname
                ?? $this->user?->name;
        });

        $wineImage = null;
        if ($this->relationLoaded('wine') && $this->wine) {
            $primary = $this->wine->relationLoaded('images')
                ? ($this->wine->images->firstWhere('is_primary', true) ?? $this->wine->images->first())
                : null;
            $wineImage = $primary?->image_path;
        }

        return [
            'id' => $this->id,
            'content' => $this->content,
            'post_type' => $this->post_type,
            'author' => $this->whenLoaded('user', fn () => [
                'id' => $this->user?->id,
                'display_name' => $nickname,
            ]),
            'wine' => $this->whenLoaded('wine', function () use ($wineImage) {
                if (! $this->wine) {
                    return null;
                }

                return [
                    'id' => $this->wine->id,
                    'name' => $this->wine->name,
                    'currency' => $this->wine->currency,
                    'price_from' => $this->wine->price_from,
                    'image_path' => $wineImage,
                    'brand' => $this->wine->relationLoaded('brand') && $this->wine->brand
                        ? ['name' => $this->wine->brand->name]
                        : null,
                ];
            }),
            'room' => $this->whenLoaded('room', fn () => $this->room ? [
                'id' => $this->room->id,
                'name' => $this->room->name,
                'slug' => $this->room->slug,
            ] : null),
            'media' => $this->whenLoaded('media', fn () => $this->media->map(fn ($item) => [
                'id' => $item->id,
                'image_path' => $item->image_path,
            ])),
            'reactions_count' => $this->when(isset($this->reactions_count), $this->reactions_count),
            'comments_count' => $this->when(isset($this->comments_count), $this->comments_count),
            'liked_by_me' => $this->when(isset($this->liked_by_me), (bool) $this->liked_by_me),
            'created_at' => optional($this->created_at)?->toIso8601String(),
        ];
    }
}
