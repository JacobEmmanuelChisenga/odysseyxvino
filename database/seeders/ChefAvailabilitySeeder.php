<?php

namespace Database\Seeders;

use App\Models\Chef;
use App\Models\ChefAvailability;
use Illuminate\Database\Seeder;

class ChefAvailabilitySeeder extends Seeder
{
    public function run(): void
    {
        $chefs = Chef::query()->get();

        foreach ($chefs as $chef) {
            foreach (range(0, 6) as $dayOfWeek) {
                ChefAvailability::query()->updateOrCreate(
                    [
                        'chef_id' => $chef->id,
                        'day_of_week' => $dayOfWeek,
                        'date' => null,
                    ],
                    [
                        'start_time' => '09:00:00',
                        'end_time' => '23:00:00',
                    ],
                );
            }
        }
    }
}
