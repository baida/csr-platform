<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\User;

beforeEach(function () {
    config(['services.sso.shared_secret' => 'test-sso-secret']);
});

it('provisions a new user via SSO when email is unknown', function () {
    $response = $this->withHeader('X-SSO-Secret', 'test-sso-secret')
        ->postJson('/api/v1/auth/sso/exchange', [
            'email' => 'new@acme.com',
            'name' => 'New Employee',
            'roles' => ['employee'],
        ]);

    $response->assertOk()->assertJsonStructure(['token']);

    $this->assertDatabaseHas('users', [
        'email' => 'new@acme.com',
        'name' => 'New Employee',
        'role' => UserRole::Employee->value,
    ]);
});

it('matches an existing user by email and refreshes the role from claims', function () {
    User::factory()->create([
        'email' => 'john@acme.com',
        'name' => 'John Doe (old)',
        'role' => UserRole::Employee,
    ]);

    $response = $this->withHeader('X-SSO-Secret', 'test-sso-secret')
        ->postJson('/api/v1/auth/sso/exchange', [
            'email' => 'john@acme.com',
            'name' => 'John Doe',
            'roles' => ['admin', 'employee'],
        ]);

    $response->assertOk();

    $this->assertDatabaseHas('users', [
        'email' => 'john@acme.com',
        'name' => 'John Doe',
        'role' => UserRole::Admin->value,
    ]);

    expect(User::where('email', 'john@acme.com')->count())->toBe(1);
});

it('rejects an SSO exchange with a wrong shared secret', function () {
    $response = $this->withHeader('X-SSO-Secret', 'wrong-secret')
        ->postJson('/api/v1/auth/sso/exchange', [
            'email' => 'attacker@acme.com',
            'name' => 'Attacker',
            'roles' => ['admin'],
        ]);

    $response->assertForbidden();
    $this->assertDatabaseMissing('users', ['email' => 'attacker@acme.com']);
});

it('rejects an SSO exchange with no shared secret header', function () {
    $response = $this->postJson('/api/v1/auth/sso/exchange', [
        'email' => 'attacker@acme.com',
        'name' => 'Attacker',
    ]);

    $response->assertForbidden();
});

it('rejects an SSO exchange when the server has no configured secret', function () {
    config(['services.sso.shared_secret' => null]);

    $response = $this->withHeader('X-SSO-Secret', '')
        ->postJson('/api/v1/auth/sso/exchange', [
            'email' => 'attacker@acme.com',
            'name' => 'Attacker',
        ]);

    $response->assertForbidden();
});
