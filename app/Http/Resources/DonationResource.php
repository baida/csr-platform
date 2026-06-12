<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\DonationStatus;
use App\Models\Campaign;
use App\Models\Donation;
use App\Support\MoneyFormatter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Donation */
class DonationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var DonationStatus $status */
        $status = $this->status;

        /** @var Campaign $campaign */
        $campaign = $this->campaign;

        /** @var Carbon $createdAt */
        $createdAt = $this->created_at;

        return [
            'id' => $this->id,
            'donor_name' => $this->donor_name,
            'donor_email' => $this->donor_email,
            'amount' => $this->amount,
            'amount_formatted' => MoneyFormatter::format($this->amount, $this->currency),
            'currency' => $this->currency,
            'status' => $status->value,
            'payment_gateway' => $this->payment_gateway,
            'campaign' => [
                'id' => $campaign->id,
                'title' => $campaign->title,
            ],
            'created_at' => $createdAt->toIso8601String(),
        ];
    }
}
