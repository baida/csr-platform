<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\User;
use App\Support\MoneyFormatter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Campaign */
class CampaignResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var CampaignStatus $status */
        $status = $this->status;

        /** @var User $user */
        $user = $this->user;

        /** @var Carbon|null $endsAt */
        $endsAt = $this->ends_at;

        /** @var Carbon|null $createdAt */
        $createdAt = $this->created_at;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'goal_amount' => $this->goal_amount,
            'goal_amount_formatted' => MoneyFormatter::format($this->goal_amount, $this->currency),
            'collected_amount' => $this->collected_amount,
            'collected_amount_formatted' => MoneyFormatter::format($this->collected_amount, $this->currency),
            'currency' => $this->currency,
            'status' => $status->value,
            'ends_at' => $endsAt?->toIso8601String(),
            'author' => [
                'id' => $user->id,
                'name' => $user->name,
            ],
            'created_at' => $createdAt?->toIso8601String(),
        ];
    }
}
