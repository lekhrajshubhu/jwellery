<?php

use Systha\Jwellery\Domains\Auth\Services\JwtService;

beforeEach(function (): void {
    config()->set('jwellery.jwt.secret', 'test-secret-for-jwellery-jwt-tests');
    config()->set('jwellery.jwt.issuer', 'http://localhost');
    config()->set('jwt.secret', 'test-secret-for-jwellery-jwt-tests');
    config()->set('jwt.ttl', 60);
});

it('attempt returns a jwt for valid credentials', function (): void {
    $user = \Systha\Jwellery\Domains\Auth\Models\Client::query()->create([
        'name' => 'Test Client',
        'email' => 'client@example.com',
        'password' => 'password',
    ]);

    $service = app(JwtService::class);

    $token = $service->attempt([
        'email' => $user->email,
        'password' => 'password',
    ]);

    expect($token)->toBeString();
    expect($service->payload($token))->toMatchArray([
        'iss' => 'http://localhost',
        'sub' => $user->id,
    ]);
});

it('rejects a malformed token', function (): void {
    $service = app(JwtService::class);

    expect(fn () => $service->payload('abc.def'))
        ->toThrow(\RuntimeException::class);
});
