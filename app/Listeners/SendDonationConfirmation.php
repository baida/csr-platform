<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\DonationStatus;
use App\Events\DonationMade;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Support\Facades\Log;

class SendDonationConfirmation implements ShouldDispatchAfterCommit
{
    public function handle(DonationMade $event): void
    {
        $donation = $event->donation;

        /** @var User $user */
        $user = $donation->user;

        /** @var Campaign $campaign */
        $campaign = $donation->campaign;

        /** @var DonationStatus $status */
        $status = $donation->status;

        Log::info('Donation confirmation', [
            'donation_id' => $donation->id,
            'user_email' => $user->email,
            'campaign_title' => $campaign->title,
            'amount' => $donation->amount,
            'currency' => $donation->currency,
            'status' => $status->value,
        ]);
    }
}
