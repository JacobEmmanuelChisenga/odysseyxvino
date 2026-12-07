<?php

namespace App\Http\Controllers\Api\V1\Experiences;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExperienceBookingResource;
use App\Http\Resources\PackageResource;
use App\Models\Chef;
use App\Models\Package;
use App\Services\Experiences\ExperienceBookingService;
use App\Services\Experiences\PackagePricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PackageController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $packages = Package::query()
            ->with(['category', 'items.wine', 'items.menu', 'experienceAddons'])
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->when($request->filled('category_id'), fn ($q) => $q->where('package_category_id', $request->integer('category_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('package_type', $request->string('type')))
            ->paginate((int) $request->integer('per_page', 15));

        return PackageResource::collection($packages);
    }

    public function show(int $package): PackageResource
    {
        $record = Package::query()
            ->with(['category', 'items.wine', 'items.menu', 'items.chef', 'items.experienceAddon', 'menus', 'experienceAddons', 'fixedChef'])
            ->where('status', 'active')
            ->whereKey($package)
            ->firstOrFail();

        return new PackageResource($record);
    }

    public function chefs(): JsonResponse
    {
        $chefs = Chef::query()
            ->where('status', 'available')
            ->orderByDesc('rating')
            ->orderBy('name')
            ->get(['id', 'name', 'bio', 'photo', 'rating', 'status']);

        return response()->json(['data' => $chefs]);
    }

    public function quote(Request $request, int $package, PackagePricingService $pricing): JsonResponse
    {
        $record = Package::query()
            ->with('experienceAddons')
            ->where('status', 'active')
            ->whereKey($package)
            ->firstOrFail();

        $guests = (int) $request->integer('guests', $record->min_guests ?? 1);
        $addons = $request->input('addons', []);

        return response()->json([
            'quote' => $pricing->quote($record, $guests, $addons),
        ]);
    }
}
