<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property int $userNumber
 * @property int $skillPaletteFlag
 */
final class Company extends BaseModel
{
    /** @var string */
    protected $table = 'company';

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'companyId');
    }
}
