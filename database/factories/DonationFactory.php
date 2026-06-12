<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DonationStatus;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'donor_name' => fake()->name(),
            'donor_email' => fake()->unique()->safeEmail(),
            'campaign_id' => Campaign::factory(),
            'amount' => $this->faker->numberBetween(100, 100_000),
            'currency' => 'EUR',
            'status' => DonationStatus::Completed,
            'payment_gateway' => 'adyen',
            'idempotency_key' => (string) Str::uuid(),
            'payment_metadata' => null,
        ];
    }
}
