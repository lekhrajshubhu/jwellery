<?php

use Systha\Jwellery\Domains\Auth\Models\Client;

beforeEach(function (): void {
    config()->set('jwellery.jwt.secret', 'test-secret-for-jwellery-jwt-tests');
    config()->set('jwellery.jwt.issuer', 'http://localhost');
    config()->set('jwellery.jwt.ttl', 3600);
    config()->set('jwt.secret', 'test-secret-for-jwellery-jwt-tests');
    config()->set('jwt.ttl', 60);
});

it('user can login with valid credentials', function (): void {
    $client = Client::query()->create([
        'name' => 'Test Client',
        'email' => 'client@example.com',
        'password' => 'password',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $client->email,
        'password' => 'password',
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Login successful.')
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.expires_in', 3600)
        ->assertJsonPath('data.user.id', $client->id)
        ->assertJsonPath('data.user.email', $client->email);
});

it('login fails with invalid credentials', function (): void {
    $client = Client::query()->create([
        'name' => 'Test Client',
        'email' => 'client@example.com',
        'password' => 'password',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $client->email,
        'password' => 'wrong-password',
    ])
        ->assertUnauthorized()
        ->assertExactJson([
            'success' => false,
            'message' => 'Invalid credentials.',
        ]);
});

it('auth me rejects missing token', function (): void {
    $this->getJson('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertExactJson([
            'success' => false,
            'message' => 'Unauthenticated.',
        ]);
});

it('auth me accepts valid token', function (): void {
    $client = Client::query()->create([
        'name' => 'Test Client',
        'email' => 'client@example.com',
        'password' => 'password',
    ]);

    $token = $this->postJson('/api/v1/auth/login', [
        'email' => $client->email,
        'password' => 'password',
    ])->json('data.access_token');

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', null)
        ->assertJsonPath('data.user.id', $client->id)
        ->assertJsonPath('data.user.name', $client->name)
        ->assertJsonPath('data.user.email', $client->email);
});

it('auth me returns authenticated user', function (): void {
    $client = Client::query()->create([
        'name' => 'Test Client',
        'email' => 'client@example.com',
        'password' => 'password',
    ]);

    $token = $this->postJson('/api/v1/auth/login', [
        'email' => $client->email,
        'password' => 'password',
    ])->json('data.access_token');

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertExactJson([
            'success' => true,
            'message' => null,
            'data' => [
                'user' => [
                    'id' => $client->id,
                    'name' => $client->name,
                    'email' => $client->email,
                ],
            ],
        ]);
});

it('logout requires authentication', function (): void {
    $this->postJson('/api/v1/auth/logout')
        ->assertUnauthorized()
        ->assertExactJson([
            'success' => false,
            'message' => 'Unauthenticated.',
        ]);
});

it('logout returns successful response', function (): void {
    $client = Client::query()->create([
        'name' => 'Test Client',
        'email' => 'client@example.com',
        'password' => 'password',
    ]);

    $token = $this->postJson('/api/v1/auth/login', [
        'email' => $client->email,
        'password' => 'password',
    ])->json('data.access_token');

    $this->withToken($token)
        ->postJson('/api/v1/auth/logout')
        ->assertOk()
        ->assertExactJson([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
});
