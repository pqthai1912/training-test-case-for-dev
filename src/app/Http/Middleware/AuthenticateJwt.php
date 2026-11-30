<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use App\Exceptions\ApiException;
use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final readonly class AuthenticateJwt
{
    public function __construct(private JwtService $jwt) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (! is_string($token) || $token === '') {
            throw ApiException::invalidToken();
        }

        $payload = $this->jwt->decode($token);
        $payloadId = $payload['id'] ?? null;
        $user = User::query()->find(is_numeric($payloadId) ? (int) $payloadId : 0);
        if (! $user instanceof User || $user->status !== UserStatus::Active) {
            throw ApiException::invalidToken();
        }

        Auth::setUser($user);
        $request->setUserResolver(static fn (): User => $user);

        return $next($request);
    }
}
