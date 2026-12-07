<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Odyssey venue (at_venue packages)
    |--------------------------------------------------------------------------
    */
    'venue' => [
        'name' => env('EXPERIENCE_VENUE_NAME', 'Odyssey X Vino Tasting Room'),
        'address_line' => env('EXPERIENCE_VENUE_ADDRESS', 'Plot 1, Addis Ababa Drive'),
        'area' => env('EXPERIENCE_VENUE_AREA', 'Rhodes Park'),
        'city' => env('EXPERIENCE_VENUE_CITY', 'Lusaka'),
        'province' => env('EXPERIENCE_VENUE_PROVINCE', 'Lusaka'),
        'directions' => env(
            'EXPERIENCE_VENUE_DIRECTIONS',
            'Please arrive 10 minutes before your session. Parking is available on site.'
        ),
    ],
];