<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property int $displayOrder
 * @property int|null $highOrganizationId
 * @property int $companyId
 * @property int $layerId
 * @property-read Layer $layer
 * @property-read Organization|null $parent
 */
final class Organization extends BaseModel
{
    /** @var string */
    protected $table = 'organization';

    /** @return BelongsTo<Layer, $this> */
    public function layer(): BelongsTo
    {
        return $this->belongsTo(Layer::class, 'layerId');
    }

    /** @return BelongsTo<Organization, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'highOrganizationId');
    }

    /** @return HasMany<Organization, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'highOrganizationId');
    }
}
