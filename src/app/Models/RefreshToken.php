<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $userId
 * @property string $refreshToken
 * @property Carbon $updatedAt
 * @property-read User $user
 */
final class RefreshToken extends BaseModel
{
    /** @var string */
    protected $table = 'refreshToken';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userId');
    }
}
