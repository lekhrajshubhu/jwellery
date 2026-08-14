<?php

namespace Systha\Jwellery\Domains\Shared\Services;

use RuntimeException;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Tymon\JWTAuth\JWTGuard;

class ContactJwtService
{
    public function attempt(array $credentials): ?string
    {
        return $this->guard()->attempt($credentials);
    }

    public function refresh(): string
    {
        return $this->guard()->refresh();
    }

    public function logout(): void
    {
        $this->guard()->logout();
    }

    public function current(): ?Contact
    {
        $user = $this->guard()->user();

        return $user instanceof Contact ? $user : null;
    }

    public function guard(): JWTGuard
    {
        $guard = auth('contact');

        if (! $guard instanceof JWTGuard) {
            throw new RuntimeException('JWT contact guard is not configured.');
        }

        return $guard;
    }
}
