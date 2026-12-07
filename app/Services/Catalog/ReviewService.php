<?php

namespace App\Services\Catalog;

use App\Models\Review;
use App\Models\User;
use App\Models\Wine;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    public function listForWine(int $wineId, int $perPage = 15): LengthAwarePaginator
    {
        Wine::query()->whereKey($wineId)->where('status', true)->firstOrFail();

        return Review::query()
            ->with('user:id,name')
            ->where('wine_id', $wineId)
            ->where('status', true)
            ->latest('id')
            ->paginate($perPage);
    }

    public function upsert(User $user, int $wineId, array $data): Review
    {
        Wine::query()->whereKey($wineId)->where('status', true)->firstOrFail();

        $rating = (int) $data['rating'];
        if ($rating < 1 || $rating > 5) {
            throw ValidationException::withMessages([
                'rating' => ['Rating must be between 1 and 5.'],
            ]);
        }

        return Review::query()->updateOrCreate(
            ['user_id' => $user->id, 'wine_id' => $wineId],
            [
                'rating' => $rating,
                'comment' => $data['comment'] ?? null,
                'status' => true,
            ],
        )->load('user:id,name');
    }

    public function delete(User $user, int $wineId): void
    {
        Review::query()
            ->where('user_id', $user->id)
            ->where('wine_id', $wineId)
            ->delete();
    }
}
