<?php

namespace Database\Seeders;

use App\Models\DeliveryTimeSlot;
use Illuminate\Database\Seeder;

class DeliveryTimeSlotSeeder extends Seeder
{
    public function run(): void
    {
        $slots = [
            ['label' => '10:00 – 12:00', 'start_time' => '10:00:00', 'end_time' => '12:00:00', 'sort_order' => 1],
            ['label' => '12:00 – 14:00', 'start_time' => '12:00:00', 'end_time' => '14:00:00', 'sort_order' => 2],
            ['label' => '14:00 – 16:00', 'start_time' => '14:00:00', 'end_time' => '16:00:00', 'sort_order' => 3],
            ['label' => '16:00 – 18:00', 'start_time' => '16:00:00', 'end_time' => '18:00:00', 'sort_order' => 4],
        ];

        foreach ($slots as $slot) {
            DeliveryTimeSlot::query()->updateOrCreate(
                ['label' => $slot['label']],
                ['start_time' => $slot['start_time'], 'end_time' => $slot['end_time'], 'sort_order' => $slot['sort_order'], 'status' => true],
            );
        }
    }
}
