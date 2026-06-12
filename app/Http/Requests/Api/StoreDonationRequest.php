<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Enums\CampaignStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'campaign_id' => [
                'required',
                'integer',
                Rule::exists('campaigns', 'id')->where('status', CampaignStatus::Active->value),
            ],
            'amount' => ['required', 'integer', 'min:1'],
        ];
    }
}
