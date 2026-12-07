<?php

namespace App\Services\Payments\Lenco;

use App\Contracts\Payments\CollectionGateway;
use Illuminate\Support\Facades\Cache;

class MockLencoCollectionGateway implements CollectionGateway
{
    public function isMock(): bool
    {
        return true;
    }

    public function requestMobileMoneyCollection(
        string $reference,
        string $phone,
        string $operator,
        string $amount,
        string $currency,
    ): array {
        $this->remember($reference, [
            'reference' => $reference,
            'phone' => $phone,
            'operator' => $operator,
            'amount' => $amount,
            'status' => 'pay-offline',
        ]);

        return [
            'status' => 'pending',
            'provider_status' => 'pay-offline',
            'raw' => ['mock' => true, 'reference' => $reference],
        ];
    }

    public function getCollectionStatus(string $reference): array
    {
        $cached = Cache::get($this->cacheKey($reference));

        if (! is_array($cached)) {
            return [
                'status' => 'pending',
                'provider_status' => 'pay-offline',
                'raw' => ['mock' => true],
            ];
        }

        $provider = (string) ($cached['status'] ?? 'pay-offline');

        return [
            'status' => $provider === 'successful' ? 'successful' : ($provider === 'failed' ? 'failed' : 'pending'),
            'provider_status' => $provider,
            'raw' => $cached,
        ];
    }

    public function resolve(string $reference, string $result): array
    {
        $cached = Cache::get($this->cacheKey($reference), []);
        $cached['status'] = $result === 'successful' ? 'successful' : 'failed';
        $this->remember($reference, $cached);

        return $this->getCollectionStatus($reference);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function remember(string $reference, array $payload): void
    {
        Cache::put($this->cacheKey($reference), $payload, now()->addHours(2));
    }

    private function cacheKey(string $reference): string
    {
        return 'lenco_mock:'.$reference;
    }
}