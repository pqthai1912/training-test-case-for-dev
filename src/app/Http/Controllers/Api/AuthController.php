<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\TokenRequest;
use App\Models\User;
use App\Services\AuthService;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;

final class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth, private readonly JwtService $jwt) {}

    public function login(LoginRequest $request): JsonResponse
    {
        return response()->json($this->auth->login($request->string('email')->toString(), $request->string('password')->toString()));
    }

    public function refresh(TokenRequest $request): JsonResponse
    {
        return response()->json(['accessToken' => $this->jwt->refresh($request->string('refreshToken')->toString())]);
    }

    public function logout(TokenRequest $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->auth->logout($actor, $request->string('refreshToken')->toString());

        return response()->json(null, 204);
    }
}
