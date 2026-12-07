<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\WineIndexRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\WineResource;
use App\Models\Category;
use App\Services\Catalog\WineCatalogService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class WineController extends Controller
{
    public function __construct(
        private readonly WineCatalogService $catalogService,
    ) {}

    public function index(WineIndexRequest $request): AnonymousResourceCollection
    {
        $wines = $this->catalogService->list($request->validated());

        return WineResource::collection($wines);
    }

    public function featured(): AnonymousResourceCollection
    {
        return WineResource::collection($this->catalogService->featured());
    }

    public function topRated(): AnonymousResourceCollection
    {
        return WineResource::collection($this->catalogService->topRated());
    }

    public function show(int $wine): WineResource
    {
        return new WineResource($this->catalogService->detail($wine));
    }

    public function categories(): AnonymousResourceCollection
    {
        $categories = Cache::remember('catalog.categories', now()->addMinutes(5), function () {
            return Category::query()
                ->where('status', true)
                ->orderBy('name')
                ->get();
        });

        return CategoryResource::collection($categories);
    }
}
