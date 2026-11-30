<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;

final readonly class AuditStamp
{
    /** @return array{createdAt: CarbonImmutable, createdBy: int, createdUserName: string, updatedAt: CarbonImmutable, updatedBy: int, updatedUserName: string} */
    public static function creating(User $actor): array
    {
        $now = CarbonImmutable::now('UTC');

        return [
            'createdAt' => $now,
            'createdBy' => (int) $actor->id,
            'createdUserName' => $actor->name,
            'updatedAt' => $now,
            'updatedBy' => (int) $actor->id,
            'updatedUserName' => $actor->name,
        ];
    }

    /** @return array{updatedAt: CarbonImmutable, updatedBy: int, updatedUserName: string} */
    public static function updating(User $actor): array
    {
        return [
            'updatedAt' => CarbonImmutable::now('UTC'),
            'updatedBy' => (int) $actor->id,
            'updatedUserName' => $actor->name,
        ];
    }
}
