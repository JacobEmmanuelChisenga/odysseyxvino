<?php

namespace App\Http\Controllers\Api\V1\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\Customers\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profiles) {}

    public function show(Request $request): UserResource
    {
        return new UserResource($request->user()->load('customerProfile'));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->profiles->update($request->user(), $request->validated());

        return response()->json([
            'message' => 'Profile updated.',
            'user' => new UserResource($user),
        ]);
    }
}
