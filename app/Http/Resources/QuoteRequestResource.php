<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\QuoteRequest */
class QuoteRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'request_number' => $this->request_number,
            'package_id' => $this->package_id,
            'guests' => $this->guests,
            'preferred_date' => optional($this->preferred_date)?->toDateString(),
            'location' => $this->location,
            'budget_range' => $this->budget_range,
            'requirements' => $this->requirements,
            'status' => $this->status,
            'created_at' => optional($this->created_at)?->toIso8601String(),
        ];
    }
}
