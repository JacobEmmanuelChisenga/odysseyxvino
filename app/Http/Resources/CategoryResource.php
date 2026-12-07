<?php

namespace App\Http\Resources;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Category */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'image' => MediaUrl::normalizeStoredPath($this->image),
            'image_url' => MediaUrl::resolve($this->image),
            'parent_id' => $this->parent_id,
            'status' => (bool) $this->status,
        ];
    }
}
