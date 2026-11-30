<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $id
 * @property string $name
 * @property int $displayOrder
 * @property int $companyId
 * @property Pivot $pivot
 */
final class Group extends BaseModel
{
    /** @var string */
    protected $table = 'group';
}
