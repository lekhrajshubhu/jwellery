<?php

namespace Systha\Jwellery\Domains\Auth\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Systha\Jwellery\Domains\Auth\Services\JwtService;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthenticate
{
    public function __construct(
        private readonly JwtService $jwtService
    ) {
    }

    public function handle(Request $request, Closure $next): JsonResponse|Response
    {
        $token = $request->bearerToken();

        if (! is_string($token) || $token === '') {
            return $this->unauthenticated();
        }

        $client = $this->jwtService->client($token);

        if (! $client) {
            return $this->unauthenticated();
        }

        Auth::setUser($client);
        $request->setUserResolver(static fn () => $client);
        $request->attributes->set(
            'jwt',
            $this->jwtService->payload($token)
        );

        return $next($request);
    }

    private function unauthenticated(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated.',
        ], 401);
    }
}
