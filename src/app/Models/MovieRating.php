<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class MovieRating extends BaseModel
{
    /** @var string */
    protected $table = 'movieRating';

    /** @return BelongsTo<Movie, $this> */
    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class, 'movieId');
    }
}
