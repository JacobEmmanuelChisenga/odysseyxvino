<?php

namespace App\Http\Controllers\Api\V1\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\StoreAddressRequest;
use App\Http\Requests\Customers\UpdateAddressRequest;
use App\Http\Resources\AddressResource;
use App\Http\Resources\DeliveryZoneResource;
use App\Models\Address;
use App\Services\Customers\AddressService;
use App\Services\Location\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AddressController extends Controller
{
    public function __construct(
        private readonly AddressService $addresses,
        private readonly LocationService $locations,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return AddressResource::collection($this->addresses->list($request->user()));
    }

    public function store(StoreAddressRequest $request): JsonResponse
    {
        $address = $this->addresses->create($request->user(), $request->validated());

        return response()->json([
            'message' => 'Address saved.',
            'address' => new AddressResource($address),
        ], 201);
    }

    public function update(UpdateAddressRequest $request, Address $address): JsonResponse
    {
        $this->authorizeAddress($request, $address);
        $address = $this->addresses->update($address, $request->validated());

        return response()->json([
            'message' => 'Address updated.',
            'address' => new AddressResource($address),
        ]);
    }

    public function destroy(Request $request, Address $address): JsonResponse
    {
        $this->authorizeAddress($request, $address);
        $this->addresses->delete($address);

        return response()->json(['message' => 'Address deleted.']);
    }

    public function deliveryZone(Request $request, Address $address): JsonResponse
    {
        $this->authorizeAddress($request, $address);
        $zone = $this->locations->determineDeliveryZone($address);

        return response()->json([
            'zone' => new DeliveryZoneResource($zone),
            'delivery_fee' => (float) $zone->delivery_fee,
            'currency' => config('wine.currency', 'ZMW'),
        ]);
    }

    private function authorizeAddress(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 404);
    }
}
