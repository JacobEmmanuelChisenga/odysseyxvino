<?php

namespace App\Services\Chat;

use App\Models\CustomerProfile;
use Illuminate\Support\Str;

class NicknameGenerator
{
    /** @var list<string> */
    private array $adjectives = [
        'Crimson', 'Velvet', 'Golden', 'Amber', 'Ruby', 'Noble',
        'Silk', 'Oak', 'Storm', 'Moon', 'Sunset', 'Copper',
        'Wild', 'Quiet', 'Bold', 'Mellow', 'Bright', 'Dark',
    ];

    /** @var list<string> */
    private array $nouns = [
        'WineFox', 'Glass', 'Cork', 'Vine', 'Barrel', 'Cellar',
        'Grape', 'Decanter', 'Vintage', 'Stem', 'Pour', 'Aroma',
        'Blend', 'Terroir', 'Harvest', 'Crystal', 'Flute', 'Sommelier',
    ];

    public function generate(): string
    {
        for ($i = 0; $i < 25; $i++) {
            $nickname = $this->adjectives[array_rand($this->adjectives)]
                .$this->nouns[array_rand($this->nouns)];

            if ($i > 10) {
                $nickname .= random_int(10, 99);
            }

            if (! CustomerProfile::query()->where('chat_nickname', $nickname)->exists()) {
                return $nickname;
            }
        }

        return 'WineGuest'.Str::upper(Str::random(4));
    }
}
