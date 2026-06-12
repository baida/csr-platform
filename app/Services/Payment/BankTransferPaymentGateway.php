<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;

class BankTransferPaymentGateway implements PaymentGatewayInterface
{
    /**
     * {@inheritDoc}
     */
    public function charge(int $amount, string $currency, array $metadata): array
    {
        // Bank APIs expect major unist - "12.50", not cents
        $amountForBank = bcdiv((string) $amount, '100', 2);

        // here we kind of making a bank call like $this->bankClient()->makeTransfer->($amountForBank, $currency, ...)
        // and then we receive response from the bank (also in major units)
        $bankResponse = [
            'reference' => 'BANK' . strtoupper(uniqid()),
            'iban' => 'ES91 2100 2100 2100 2100 2100',
            'amount' => $amountForBank,
            'currency' => $currency,
            'status' => 'pending',
            'message' => 'Transfer initiated, awaiting confirmation',
        ];

        // convert the bank response back to our minor units - cents
        $confirmedAmount = (int) bcmul($bankResponse['amount'], '100', 0);

        return [
            'transaction_id' => 'bank_'.uniqid(),
            'status' => $bankResponse['status'],
            'amount' => $confirmedAmount,
            'currency' => $bankResponse['currency'],
            'gateway' => 'bank_transfer',
            'raw_response' => $bankResponse,
        ];
    }
}
