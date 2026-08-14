<?php

namespace Systha\Jwellery\Domains\Auth\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Auth\Requests\LoginRequest;
use Systha\Jwellery\Domains\Auth\Resources\AuthUserResource;
use Systha\Jwellery\Domains\Auth\Services\JwtService;

class AuthController extends Controller
{
    public function __construct(
        private readonly JwtService $jwtService
    ) {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $token = $this->jwtService->attempt($credentials);

        if (! is_string($token) || $token === '') {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $client = Client::query()
            ->where('email', $credentials['email'])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => (int) config('jwellery.jwt.ttl', 3600),
                'user' => AuthUserResource::make($client)->resolve(),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => null,
            'data' => [
                'user' => AuthUserResource::make($request->user())->resolve(),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->jwtService->logout();

        // jwt-auth can blacklist tokens; token revocation can also be extended later via jti if needed.
        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }
}
