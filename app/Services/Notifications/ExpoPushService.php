<?php

namespace App\Services\Notifications;

use App\Models\DevicePushToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExpoPushService
{
    public function sendToUser(int $userId, string $title, string $body, array $data = []): void
    {
        $tokens = DevicePushToken::query()
            ->where('user_id', $userId)
            ->pluck('expo_push_token')
            ->all();

        if ($tokens === []) {
            return;
        }

        $payload = array_map(static fn (string $token) => [
            'to' => $token,
            'title' => $title,
            'body' => $body,
            'sound' => 'default',
            'priority' => 'high',
            'channelId' => 'default',
            'data' => $data,
        ], $tokens);

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->post('https://exp.host/--/api/v2/push/send', $payload);

            if (! $response->successful()) {
                Log::warning('Expo push failed', [
                    'user_id' => $userId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return;
            }

            $this->forgetUnregisteredTokens($tokens, $response->json('data'));
        } catch (\Throwable $e) {
            Log::warning('Expo push error', [
                'user_id' => $userId,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param  list<string>  $tokens
     */
    private function forgetUnregisteredTokens(array $tokens, mixed $results): void
    {
        if (! is_array($results)) {
            return;
        }

        foreach ($results as $index => $result) {
            if (! is_array($result)) {
                continue;
            }

            $error = $result['details']['error'] ?? null;
            if (($result['status'] ?? null) !== 'error' || $error !== 'DeviceNotRegistered') {
                continue;
            }

            $token = $tokens[$index] ?? null;
            if (! is_string($token) || $token === '') {
                continue;
            }

            DevicePushToken::query()->where('expo_push_token', $token)->delete();
        }
    }
}
