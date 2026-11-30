<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ConvertingStatus;
use App\Enums\MovieStatus;
use App\Enums\YesNo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property int|null $type
 * @property MovieStatus $status
 * @property ConvertingStatus $convertingStatus
 * @property string|null $moviePath
 * @property string|null $thumbnailPath
 * @property YesNo $recommend
 * @property int|null $recommendDisplayOrder
 * @property YesNo $publicFlag
 * @property int $companyId
 * @property YesNo $commonMovieFlag
 * @property int $createdBy
 * @property Carbon $createdAt
 * @property Carbon $updatedAt
 * @property-read Collection<int, MovieGood> $goods
 * @property-read Collection<int, MovieComment> $comments
 * @property-read Collection<int, MovieViewHistory> $views
 */
final class Movie extends BaseModel
{
    /** @var string */
    protected $table = 'movie';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'status' => MovieStatus::class,
            'convertingStatus' => ConvertingStatus::class,
            'recommend' => YesNo::class,
            'publicFlag' => YesNo::class,
            'commonMovieFlag' => YesNo::class,
        ]);
    }

    /** @return HasMany<MovieGood, $this> */
    public function goods(): HasMany
    {
        return $this->hasMany(MovieGood::class, 'movieId');
    }

    /** @return HasMany<MovieComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(MovieComment::class, 'movieId');
    }

    /** @return HasMany<MovieViewHistory, $this> */
    public function views(): HasMany
    {
        return $this->hasMany(MovieViewHistory::class, 'movieId');
    }
}
