<?php

namespace App\Services\Experiences;

use App\Models\Package;
use App\Models\QuoteRequest;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuoteRequestService
{
    public function create(User $user, Package $package, array $data): QuoteRequest
    {
        if ($package->pricing_type !== 'custom_quote') {
            throw ValidationException::withMessages([
                'package' => ['This package does not accept quote requests.'],
            ]);
        }

        return QuoteRequest::query()->create([
            'request_number' => $this->generateRequestNumber(),
            'user_id' => $user->id,
            'package_id' => $package->id,
            'guests' => $data['guests'] ?? null,
            'preferred_date' => $data['preferred_date'] ?? null,
            'location' => $data['location'] ?? null,
            'budget_range' => $data['budget_range'] ?? null,
            'requirements' => $data['requirements'] ?? null,
            'status' => 'pending',
        ]);
    }

    private function generateRequestNumber(): string
    {
        do {
            $number = 'QT-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (QuoteRequest::query()->where('request_number', $number)->exists());

        return $number;
    }
}
