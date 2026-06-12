<?php

declare(strict_types=1);

namespace App\Contracts;

interface PaymentGatewayInterface
{
    /**
     * Charge an amount via the gateway.
     *
     * @param int $amount Amount in the currency's minor units (e.g. 1234 = €12.34)
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    public function charge(int $amount, string $currency, array $metadata): array;
}
