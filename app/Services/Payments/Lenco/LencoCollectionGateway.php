<?php

namespace App\Services\Payments\Lenco;

use App\Contracts\Payments\CollectionGateway;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class LencoCollectionGateway implements CollectionGateway
{
    public function isMock(): bool
    {
        return false;
    }

    public function requestMobileMoneyCollection(
        string $reference,
        string $phone,
        string $operator,
        string $amount,
        string $currency,
    ): array {
        $token = (string) config('lenco.secret_key');
        if ($token === '') {
            throw new RuntimeException('LENCO_SECRET_KEY is not configured.');
        }

        $payload = [
            'amount' => (float) $amount,
            'reference' => $reference,
            'phone' => $phone,
            'operator' => $operator,
            'country' => config('lenco.country', 'zm'),
            'bearer' => config('lenco.fee_bearer', 'merchant'),
        ];

        $http = Http::timeout(30)
            ->acceptJson()
            ->withToken($token);

        if (! config('lenco.verify_ssl')) {
            $http = $http->withOptions(['verify' => false]);
        }

        $response = $http->post(config('lenco.base_url').'/collections/mobile-money', $payload);

        $body = $response->json();

        if (! $response->successful() || ! data_get($body, 'status')) {
            throw new RuntimeException(data_get($body, 'message', 'Lenco collection request failed.'));
        }

        return $this->mapLencoData(data_get($body, 'data', []));
    }

    public function getCollectionStatus(string $reference): array
    {
        $token = (string) config('lenco.secret_key');
        if ($token === '') {
            throw new RuntimeException('LENCO_SECRET_KEY is not configured.');
        }

        $http = Http::timeout(20)
            ->acceptJson()
            ->withToken($token);

        if (! config('lenco.verify_ssl')) {
            $http = $http->withOptions(['verify' => false]);
        }

        $response = $http->get(config('lenco.base_url').'/collections/status/'.$reference);

        $body = $response->json();

        if (! $response->successful() || ! data_get($body, 'status')) {
            throw new RuntimeException(data_get($body, 'message', 'Could not fetch Lenco collection status.'));
        }

        return $this->mapLencoData(data_get($body, 'data', []));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:string,provider_status:?string,raw:array<string,mixed>}
     */
    private function mapLencoData(array $data): array
    {
        $provider = (string) ($data['status'] ?? 'pending');

        return [
            'status' => $this->mapStatus($provider),
            'provider_status' => $provider,
            'raw' => $data,
        ];
    }

    private function mapStatus(string $lencoStatus): string
    {
        return match ($lencoStatus) {
            'successful' => 'successful',
            'failed' => 'failed',
            default => 'pending',
        };
    }
}