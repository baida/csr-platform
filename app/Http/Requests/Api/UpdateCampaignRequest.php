<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Enums\CampaignStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateCampaignRequest extends FormRequest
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
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'goal_amount' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', new Enum(CampaignStatus::class)],
            'ends_at' => ['sometimes', 'nullable', 'date', 'after:today'],
        ];
    }
}
