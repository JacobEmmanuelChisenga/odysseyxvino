<?php

namespace App\Http\Controllers\Api\V1\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Resources\DeliveryTimeSlotResource;
use App\Http\Resources\DeliveryZoneResource;
use App\Http\Resources\PromotionResource;
use App\Models\DeliveryTimeSlot;
use App\Models\DeliveryZone;
use App\Services\Commerce\PromotionService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogExtrasController extends Controller
{
    public function __construct(private readonly PromotionService $promotions) {}

    public function promotions(): AnonymousResourceCollection
    {
        return PromotionResource::collection($this->promotions->listActive());
    }

    public function deliveryZones(): AnonymousResourceCollection
    {
        return DeliveryZoneResource::collection(
            DeliveryZone::query()->where('status', true)->orderBy('name')->get()
        );
    }

    public function deliveryTimeSlots(): AnonymousResourceCollection
    {
        return DeliveryTimeSlotResource::collection(
            DeliveryTimeSlot::query()->where('status', true)->orderBy('sort_order')->get()
        );
    }
}
