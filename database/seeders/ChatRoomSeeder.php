<?php

namespace Database\Seeders;

use App\Models\ChatRoom;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ChatRoomSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            [
                'name' => 'Red Wines',
                'description' => 'Discuss bold reds, pairings, and cellar tips.',
            ],
            [
                'name' => 'White Wines',
                'description' => 'Crisp whites, summer pours, and seafood matches.',
            ],
            [
                'name' => 'Weekend Picks',
                'description' => 'What to open this weekend.',
            ],
            [
                'name' => 'Food Pairings',
                'description' => 'Match wines with local and international dishes.',
            ],
            [
                'name' => 'Budget Finds',
                'description' => 'Great ZMW value bottles under K200.',
            ],
            [
                'name' => 'Sparklings',
                'description' => 'Bubbly for celebrations and sundowners.',
            ],
        ];

        foreach ($rooms as $room) {
            ChatRoom::query()->firstOrCreate(
                ['slug' => Str::slug($room['name'])],
                [
                    'name' => $room['name'],
                    'description' => $room['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
