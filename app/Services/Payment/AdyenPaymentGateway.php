<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;

class AdyenPaymentGateway implements PaymentGatewayInterface
{
    /**
     * {@inheritDoc}
     */
    public function charge(int $amount, string $currency, array $metadata): array
    {
        // Mock Adyen API call
        return [
            'transaction_id' => 'adyen_'.uniqid(),
            'status' => 'completed',
            'amount' => $amount, // Adyen uses cents as units, so no conversion needed
            'currency' => $currency,
            'gateway' => 'adyen',
            'raw_response' => [
                'pspReference' => 'PSP'.strtoupper(uniqid()),
                'resultCode' => 'Authorised',
            ],
        ];
    }
}
