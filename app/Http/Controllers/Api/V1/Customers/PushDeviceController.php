<?php

namespace App\Http\Controllers\Api\V1\Customers;

use App\Http\Controllers\Controller;
use App\Models\DevicePushToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushDeviceController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'expo_push_token' => ['required', 'string', 'max:191'],
            'platform' => ['nullable', 'string', 'max:16'],
        ]);

        DevicePushToken::query()->updateOrCreate(
            ['expo_push_token' => $data['expo_push_token']],
            [
                'user_id' => $request->user()->id,
                'platform' => $data['platform'] ?? null,
            ],
        );

        return response()->json(['message' => 'Push token saved.']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'expo_push_token' => ['required', 'string', 'max:191'],
        ]);

        DevicePushToken::query()
            ->where('user_id', $request->user()->id)
            ->where('expo_push_token', $data['expo_push_token'])
            ->delete();

        return response()->json(['message' => 'Push token removed.']);
    }
}
