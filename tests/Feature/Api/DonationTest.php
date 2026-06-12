<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Events\DonationMade;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

it('allows an authenticated employee to donate to a campaign', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create();

    $response = $this->actingAs($user)
        ->withHeader('Idempotency-Key', (string) Str::uuid())
        ->postJson('/api/v1/donations', [
            'campaign_id' => $campaign->id,
            'amount' => 10000,
        ]);

    $response->assertCreated()
        ->assertJsonStructure(['data' => ['id', 'donor_name', 'donor_email', 'amount', 'status', 'campaign']]);

    $this->assertDatabaseHas('donations', [
        'user_id' => $user->id,
        'campaign_id' => $campaign->id,
        'amount' => 10000,
        'donor_email' => $user->email,
    ]);
});

it('returns the same donation for duplicate idempotency key', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create();
    $idempotencyKey = (string) Str::uuid();

    $first = $this->actingAs($user)
        ->withHeader('Idempotency-Key', $idempotencyKey)
        ->postJson('/api/v1/donations', [
            'campaign_id' => $campaign->id,
            'amount' => 10000,
        ]);

    $second = $this->actingAs($user)
        ->withHeader('Idempotency-Key', $idempotencyKey)
        ->postJson('/api/v1/donations', [
            'campaign_id' => $campaign->id,
            'amount' => 10000,
        ]);

    expect($first->status())->toBe(201);

    expect($second->status())->toBe(200);

    expect($first->json('data.id'))->toBe($second->json('data.id'));
});

it('returns a list of donations for the authenticated employee', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create();

    $this->actingAs($user)
        ->withHeader('Idempotency-Key', (string) Str::uuid())
        ->postJson('/api/v1/donations', [
            'campaign_id' => $campaign->id,
            'amount' => 5000,
        ]);

    $response = $this->actingAs($user)->getJson('/api/v1/donations');

    $response->assertOk()
        ->assertJsonCount(1, 'data');
});

it('prevents an employee from viewing another employees donation', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $campaign = Campaign::factory()->create();

    $donation = $this->actingAs($owner)
        ->withHeader('Idempotency-Key', (string) Str::uuid())
        ->postJson('/api/v1/donations', ['campaign_id' => $campaign->id, 'amount' => 10000]);

    $this->actingAs($other)
        ->getJson('/api/v1/donations/'.$donation->json('data.id'))
        ->assertNotFound();
});

it('rejects a donation to a non-active campaign', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['status' => 'completed']);

    $this->actingAs($user)
        ->withHeader('Idempotency-Key', (string) Str::uuid())
        ->postJson('/api/v1/donations', ['campaign_id' => $campaign->id, 'amount' => 10000])
        ->assertUnprocessable();
});

it('dispatches DonationMade event after a successful donation', function () {
    Event::fake();

    $user = User::factory()->create();
    $campaign = Campaign::factory()->create();

    $this->actingAs($user)
        ->withHeader('Idempotency-Key', (string) Str::uuid())
        ->postJson('/api/v1/donations', ['campaign_id' => $campaign->id, 'amount' => 10000])
        ->assertCreated();

    Event::assertDispatched(DonationMade::class);
});
