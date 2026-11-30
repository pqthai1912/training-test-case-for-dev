<?php

declare(strict_types=1);

namespace App\Models;

/**
 * @property int $id
 * @property int $movieId
 * @property int $createdBy
 */
final class MovieGood extends BaseModel
{
    /** @var string */
    protected $table = 'movieGood';
}
