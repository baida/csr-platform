<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\DonationStatus;
use App\Events\DonationMade;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class DonationService
{
    public function __construct(
        private readonly PaymentGatewayInterface $paymentGateway,
    ) {}

    /**
     * @throws Throwable
     * @throws DomainException
     */
    public function donate(
        User $user, Campaign $campaign, int $amount, string $idempotencyKey
    ): Donation {
        if ($campaign->collected_amount >= $campaign->goal_amount) {
            throw new DomainException('Campaign goal has already been reached.');
        }

        try {
            return DB::transaction(
                fn () => $this->findOrCreateDonation($user, $campaign, $amount, $campaign->currency, $idempotencyKey)
            );
        } catch (Throwable $e) {
            Log::error('Donation transaction failed', [
                'user_id' => $user->id,
                'campaign_id' => $campaign->id,
                'amount' => $amount,
                'idempotency_key' => $idempotencyKey,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }

    }

    private function findOrCreateDonation(
        User $user, Campaign $campaign, int $amount, string $currency, string $idempotencyKey
    ): Donation {
        $existing = Donation::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
        if ($existing !== null) {
            return $existing;
        }

        $paymentResult = $this->paymentGateway->charge($amount, $currency, [
            'campaign_id' => $campaign->id,
            'user_id' => $user->id,
        ]);

        $status = $paymentResult['status'] === 'completed'
            ? DonationStatus::Completed
            : DonationStatus::Pending;

        $donation = Donation::create([
            'user_id' => $user->id,
            'donor_name' => $user->name,
            'donor_email' => $user->email,
            'campaign_id' => $campaign->id,
            'amount' => $amount,
            'currency' => $currency,
            'status' => $status,
            'payment_gateway' => $paymentResult['gateway'],
            'idempotency_key' => $idempotencyKey,
            'payment_metadata' => $paymentResult['raw_response'],
        ]);

        DonationMade::dispatch($donation->load(['user', 'campaign']));

        if ($status === DonationStatus::Completed) {
            $campaign->increment('collected_amount', $amount);
        }

        return $donation;

    }
}
