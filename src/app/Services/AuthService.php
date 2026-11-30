<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserStatus;
use App\Exceptions\ApiException;
use App\Models\RefreshToken;
use App\Models\User;
use App\Support\AuditStamp;
use App\Support\MediaUrl;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;

final readonly class AuthService
{
    public function __construct(private JwtService $jwt) {}

    /** @return array<string, mixed> */
    public function login(string $email, string $password): array
    {
        $user = User::query()->with(['company', 'organization'])->where('email', $email)->first();
        if (! $user instanceof User || $user->status !== UserStatus::Active || ! Hash::check($password, $user->password)) {
            throw new ApiException(['Eメールまたはパスワードが間違っています。']);
        }
        if (! in_array($user->authority->value, [0, 1, 2], true)) {
            throw new ApiException(['データ不整合のため処理を実行出来ませんでした。システム管理者にお問い合わせください。']);
        }

        $user->forceFill(['lastLoginAt' => CarbonImmutable::now('UTC'), ...AuditStamp::updating($user)])->save();
        $tokens = $this->jwt->issue($user);
        $payload = $this->jwt->decode($tokens['accessToken']);
        $hasEvaluatedRating = $payload['hasEvaluatedRating'] ?? '0';

        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'authority' => (string) $user->authority->value,
            'imagePath' => MediaUrl::fromPath($user->imagePath),
            'adminFlag' => (string) $user->adminFlag->value,
            'hasEvaluatedRating' => is_string($hasEvaluatedRating) ? $hasEvaluatedRating : '0',
            'company' => $payload['company'],
            'organization' => $payload['organization'],
            'token' => $tokens,
        ];
    }

    public function logout(User $actor, string $token): void
    {
        $stored = RefreshToken::query()->where('refreshToken', $token)->first();
        if (! $stored instanceof RefreshToken) {
            return;
        }
        if ((int) $stored->userId !== (int) $actor->id) {
            throw ApiException::invalidToken();
        }

        $stored->delete();
    }
}
