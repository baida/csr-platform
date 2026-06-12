<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Campaign;
use App\Models\User;

it('allows an authenticated employee to create a campaign', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/v1/campaigns', [
        'title' => 'Save the Ocean',
        'description' => 'Help us clean the ocean',
        'goal_amount' => 500000,
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['data' => ['id', 'title', 'status', 'author']]);
});

it('returns a list of campaigns with pagination', function () {
    $user = User::factory()->create();
    Campaign::factory()->count(3)->for($user)->create();

    $response = $this->actingAs($user)->getJson('/api/v1/campaigns');

    $response->assertOk()
        ->assertJsonStructure(['data', 'meta', 'links'])
        ->assertJsonCount(3, 'data');
});

it('prevents an employee from updating another employees campaign', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $campaign = Campaign::factory()->for($owner)->create();

    $response = $this->actingAs($other)->putJson("/api/v1/campaigns/{$campaign->id}", [
        'title' => 'Changed title',
    ]);

    $response->assertForbidden();
});

it('allows the owner to update their campaign', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->for($user)->create();

    $response = $this->actingAs($user)->putJson("/api/v1/campaigns/{$campaign->id}", [
        'title' => 'Updated title',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.title', 'Updated title');
});

it('allows the owner to delete their campaign', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->for($user)->create();

    $response = $this->actingAs($user)->deleteJson("/api/v1/campaigns/{$campaign->id}");

    $response->assertNoContent();
});
