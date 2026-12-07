<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use App\Models\Wine;
use Illuminate\Database\Seeder;

class CommunityPostSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->where('phone', '260977888001')->first();

        if (! $author) {
            return;
        }

        $wine = Wine::query()->where('status', true)->orderBy('id')->first();

        $samples = [
            [
                'content' => 'Friday night calls for a bold red from Stellenbosch. What is everyone drinking this week?',
                'post_type' => 'drinking',
                'wine_id' => $wine?->id,
            ],
            [
                'content' => 'Pro tip: chill your Chenin for 20 minutes before opening — changes everything with grilled fish.',
                'post_type' => 'recommendation',
                'wine_id' => null,
            ],
            [
                'content' => 'Odyssey X Vino delivered in under an hour last weekend. Impressed with the cold chain.',
                'post_type' => 'general',
                'wine_id' => null,
            ],
        ];

        foreach ($samples as $row) {
            Post::query()->firstOrCreate(
                [
                    'user_id' => $author->id,
                    'content' => $row['content'],
                ],
                [
                    'post_type' => $row['post_type'],
                    'wine_id' => $row['wine_id'],
                    'status' => 'active',
                ],
            );
        }
    }
}
