<?php

namespace App\Support;

class LencoWebhookSignature
{
    public static function verify(string $rawBody, ?string $signature, ?string $apiToken): bool
    {
        if (! $signature || ! $apiToken) {
            return false;
        }

        $webhookHashKey = hash('sha256', $apiToken);
        $expected = hash_hmac('sha512', $rawBody, $webhookHashKey);

        return hash_equals($expected, $signature);
    }
}