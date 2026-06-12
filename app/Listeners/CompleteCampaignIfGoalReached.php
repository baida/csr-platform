<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\CampaignStatus;
use App\Events\DonationMade;
use App\Models\Campaign;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class CompleteCampaignIfGoalReached implements ShouldDispatchAfterCommit
{
    public function handle(DonationMade $event): void
    {
        /** @var Campaign $campaign */
        $campaign = $event->donation->campaign;

        if ($campaign->collected_amount >= $campaign->goal_amount) {
            $campaign->update(['status' => CampaignStatus::Completed]);
        }
    }
}
