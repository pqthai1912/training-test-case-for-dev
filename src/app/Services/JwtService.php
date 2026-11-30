<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\MovieRating;
use App\Models\RefreshToken;
use App\Models\User;
use App\Support\AuditStamp;
use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final readonly class JwtService
{
    /** @return array{accessToken: string, refreshToken: string} */
    public function issue(User $user): array
    {
        $refresh = (string) Str::uuid();
        RefreshToken::query()->create([
            'userId' => $user->id,
            'refreshToken' => $refresh,
            ...AuditStamp::creating($user),
        ]);

        return ['accessToken' => $this->accessToken($user), 'refreshToken' => $refresh];
    }

    public function refresh(string $token): string
    {
        return DB::transaction(function () use ($token): string {
            $stored = RefreshToken::query()->where('refreshToken', $token)->lockForUpdate()->first();
            if (! $stored instanceof RefreshToken) {
                throw ApiException::invalidToken();
            }

            $stored->load('user.organization', 'user.company');
            $user = $stored->user;
            $expiresAt = CarbonImmutable::parse($stored->updatedAt, 'UTC')
                ->addDays($this->configInt('jwt.refresh_ttl_days', 14));

            if (! $user instanceof User || $user->status->value === 1 || $expiresAt->isPast()) {
                throw ApiException::invalidToken();
            }

            if (! in_array($user->authority->value, [0, 1, 2], true)) {
                throw new ApiException(['データ不整合のため処理を実行出来ませんでした。システム管理者にお問い合わせください。']);
            }

            $stored->forceFill(AuditStamp::updating($user))->save();

            return $this->accessToken($user);
        });
    }

    /** @return array<string, mixed> */
    public function decode(string $token): array
    {
        try {
            $secret = $this->secret();
            $decoded = JWT::decode($token, new Key($secret, $this->configString('jwt.algorithm', 'HS256')));

            return (array) $decoded;
        } catch (Throwable) {
            throw ApiException::invalidToken();
        }
    }

    public function accessToken(User $user): string
    {
        $user->loadMissing(['company', 'organization']);
        $issuedAt = CarbonImmutable::now('UTC');
        $hasEvaluatedRating = MovieRating::query()
            ->whereHas('movie', fn ($query) => $query->where('ratingTargetUserId', $user->id))
            ->where('updatedAt', '>=', $issuedAt->subYears(3))
            ->exists();

        $payload = [
            'iss' => $this->configString('jwt.issuer', 'http://train-test-case.local'),
            'id' => (string) $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'authority' => (string) $user->authority->value,
            'imagePath' => $user->imagePath,
            'adminFlag' => (string) $user->adminFlag->value,
            'hasEvaluatedRating' => $hasEvaluatedRating ? '1' : '0',
            'company' => [
                'id' => (string) $user->company->id,
                'name' => $user->company->name,
                'skillPaletteFlag' => (string) $user->company->skillPaletteFlag,
            ],
            'organization' => [
                'id' => (string) $user->organization->id,
                'name' => $user->organization->name,
                'displayOrder' => (string) $user->organization->displayOrder,
                'highOrganizationId' => $user->organization->highOrganizationId === null ? null : (string) $user->organization->highOrganizationId,
                'layerId' => (string) $user->organization->layerId,
            ],
            'iat' => $issuedAt->timestamp,
            'exp' => $issuedAt->addMinutes($this->configInt('jwt.access_ttl_minutes', 120))->timestamp,
        ];

        return JWT::encode($payload, $this->secret(), $this->configString('jwt.algorithm', 'HS256'));
    }

    private function secret(): string
    {
        $secret = $this->configString('jwt.secret');
        if (strlen($secret) < 32) {
            throw new ApiException(['環境変数エラー。システム管理者にお問い合わせください。'], 500);
        }

        return $secret;
    }

    private function configInt(string $key, int $default): int
    {
        $value = config($key, $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    private function configString(string $key, string $default = ''): string
    {
        $value = config($key, $default);

        return is_string($value) ? $value : $default;
    }
}
