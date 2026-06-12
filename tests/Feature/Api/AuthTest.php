<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('allows an employee to create an account', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'John Doe',
        'email' => 'john@acme.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['token']);

    $this->assertDatabaseHas('users', ['email' => 'john@acme.com']);
});

it('rejects registration when passwords do not match', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Doe John',
        'email' => 'doe@acme.com',
        'password' => 'password123',
        'password_confirmation' => 'different',
    ]);

    $response->assertUnprocessable();
});

it('rejects registration with a duplicate email', function () {
    User::factory()->create(['email' => 'john@acme.com']);

    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'John Doe',
        'email' => 'john@acme.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertUnprocessable();
});

it('allows an employee to login with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'test@acme.com',
        'password' => Hash::make('password'),
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'test@acme.com',
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token']);
});

it('rejects login with invalid credentials', function () {
    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'wrong@acme.com',
        'password' => 'wrongpassword',
    ]);

    $response->assertUnauthorized();
});

it('allows an authenticated employee to logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/auth/logout');

    $response->assertOk()
        ->assertJson(['message' => 'Logged out']);
});
