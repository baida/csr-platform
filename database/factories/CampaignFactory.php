<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'goal_amount' => $this->faker->numberBetween(10000, 1000000),
            'currency' => 'EUR',
            'collected_amount' => 0,
            'status' => CampaignStatus::Active,
            'ends_at' => $this->faker->optional()->dateTimeBetween('+1 week', '+6 months'),
        ];
    }
}
