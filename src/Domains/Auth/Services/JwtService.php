<?php

namespace Systha\Jwellery\Domains\Auth\Services;

use App\Models\User;
use RuntimeException;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Tymon\JWTAuth\JWTGuard;

class JwtService
{
    public function attempt(array $credentials): ?string
    {
        return $this->guard()->attempt($credentials);
    }

    public function logout(): void
    {
        $this->guard()->logout();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(?string $token = null): array
    {
        try {
            $guard = $this->guard();

            if (is_string($token) && $token !== '') {
                $guard->setToken($token);
            }

            $payload = $guard->payload()->toArray();
        } catch (\Throwable) {
            throw new RuntimeException('Invalid JWT token.');
        }

        if (! is_array($payload)) {
            throw new RuntimeException('Invalid JWT token.');
        }

        $issuer = config('jwellery.jwt.issuer');

        if (is_string($issuer) && $issuer !== '' && ($payload['iss'] ?? null) !== $issuer) {
            throw new RuntimeException('JWT issuer mismatch.');
        }

        if (! array_key_exists('sub', $payload) || ! $this->isValidSubject($payload['sub'])) {
            throw new RuntimeException('JWT subject is invalid.');
        }

        return $payload;
    }

    public function user(?string $token = null): ?User
    {
        try {
            $guard = $this->guard();

            if (is_string($token) && $token !== '') {
                $guard->setToken($token);
            }

            $user = $guard->user();
        } catch (\Throwable) {
            return null;
        }

        return $user instanceof User ? $user : null;
    }

    public function client(?string $token = null): ?Client
    {
        try {
            $guard = $this->guard();

            if (is_string($token) && $token !== '') {
                $guard->setToken($token);
            }

            $user = $guard->user();
        } catch (\Throwable) {
            return null;
        }

        return $user instanceof Client ? $user : null;
    }

    private function isValidSubject(mixed $subject): bool
    {
        return is_int($subject) || (is_string($subject) && $subject !== '');
    }

    /**
     * @return JWTGuard
     */
    private function guard(): JWTGuard
    {
        $guard = auth('api');

        if (! $guard instanceof JWTGuard) {
            throw new RuntimeException('JWT guard is not configured.');
        }

        return $guard;
    }
}
