<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['key' => 'app.currency', 'value' => 'ZMW', 'type' => 'text'],
            ['key' => 'delivery.min_order_amount', 'value' => '100', 'type' => 'number'],
            ['key' => 'delivery.free_threshold', 'value' => '500', 'type' => 'number'],
            ['key' => 'chat.enabled', 'value' => '1', 'type' => 'boolean'],
            ['key' => 'support.phone', 'value' => '260970000000', 'type' => 'text'],
        ];

        foreach ($defaults as $row) {
            Setting::query()->updateOrCreate(
                ['key' => $row['key']],
                ['value' => $row['value'], 'type' => $row['type']],
            );
        }
    }
}
