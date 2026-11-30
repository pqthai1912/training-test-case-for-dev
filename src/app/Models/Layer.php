<?php

declare(strict_types=1);

namespace App\Models;

/**
 * @property int $id
 * @property string $name
 */

use Illuminate\Database\Eloquent\Relations\HasMany;

final class Layer extends BaseModel
{
    /** @var string */
    protected $table = 'layer';

    /** @return HasMany<Organization, $this> */
    public function organizations(): HasMany
    {
        return $this->hasMany(Organization::class, 'layerId');
    }
}
