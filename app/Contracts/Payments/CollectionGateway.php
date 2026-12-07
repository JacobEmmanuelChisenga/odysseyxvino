<?php

namespace App\Contracts\Payments;

interface CollectionGateway
{
    /**
     * @return array{status:string,provider_status:?string,raw?:array<string,mixed>}
     */
    public function requestMobileMoneyCollection(
        string $reference,
        string $phone,
        string $operator,
        string $amount,
        string $currency,
    ): array;

    /**
     * @return array{status:string,provider_status:?string,raw?:array<string,mixed>}
     */
    public function getCollectionStatus(string $reference): array;

    public function isMock(): bool;
}