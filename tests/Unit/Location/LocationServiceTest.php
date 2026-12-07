<?php

namespace Tests\Unit\Location;

use App\Models\Address;
use App\Models\DeliveryZone;
use App\Models\User;
use App\Services\Location\LocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_matches_delivery_zone_by_area(): void
    {
        DeliveryZone::query()->create([
            'name' => 'Lusaka Central',
            'delivery_fee' => 35,
            'areas' => ['Kabulonga', 'Roma'],
            'status' => true,
        ]);

        $user = User::factory()->create();
        $address = Address::query()->create([
            'user_id' => $user->id,
            'label' => 'Home',
            'province' => 'Lusaka',
            'city' => 'Lusaka',
            'area' => 'Kabulonga',
            'address_line' => 'Plot 123',
        ]);

        $zone = app(LocationService::class)->determineDeliveryZone($address);

        $this->assertSame('Lusaka Central', $zone->name);
        $this->assertSame(35.0, (float) $zone->delivery_fee);
    }

    public function test_it_matches_delivery_zone_by_city_when_area_is_empty(): void
    {
        DeliveryZone::query()->create([
            'name' => 'Lusaka Central',
            'delivery_fee' => 35,
            'areas' => ['Kabulonga', 'Roma'],
            'status' => true,
        ]);

        DeliveryZone::query()->create([
            'name' => 'Ndola',
            'delivery_fee' => 55,
            'areas' => ['Kansenshi', 'Masala'],
            'status' => true,
        ]);

        $user = User::factory()->create();
        $address = Address::query()->create([
            'user_id' => $user->id,
            'label' => 'Home',
            'province' => 'Lusaka',
            'city' => 'Lusaka',
            'area' => null,
            'address_line' => 'Plot 1',
        ]);

        $zone = app(LocationService::class)->determineDeliveryZone($address);

        $this->assertSame('Lusaka Central', $zone->name);
    }

    public function test_it_rejects_address_outside_known_areas(): void
    {
        DeliveryZone::query()->create([
            'name' => 'Lusaka Central',
            'delivery_fee' => 35,
            'areas' => ['Kabulonga'],
            'status' => true,
        ]);

        $user = User::factory()->create();
        $address = Address::query()->create([
            'user_id' => $user->id,
            'label' => 'Home',
            'province' => 'Copperbelt',
            'city' => 'Kitwe',
            'area' => 'Nkana',
            'address_line' => 'Plot 9',
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(LocationService::class)->determineDeliveryZone($address);
    }
}
