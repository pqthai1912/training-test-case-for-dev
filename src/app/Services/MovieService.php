<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Authority;
use App\Enums\MovieStatus;
use App\Enums\YesNo;
use App\Exceptions\ApiException;
use App\Models\Movie;
use App\Models\MovieGood;
use App\Models\User;
use App\Support\AuditStamp;
use Illuminate\Support\Facades\DB;

final readonly class MovieService
{
    public function like(User $actor, int $movieId): MovieGood
    {
        $movie = $this->availableMovie($actor, $movieId, false);
        $existing = MovieGood::query()->where('movieId', $movie->id)->where('createdBy', $actor->id)->first();
        if ($existing instanceof MovieGood) {
            return $existing;
        }

        return MovieGood::query()->create(['movieId' => $movie->id, ...AuditStamp::creating($actor)]);
    }

    public function unlike(User $actor, int $movieId): void
    {
        $movie = $this->availableMovie($actor, $movieId, true);
        MovieGood::query()->where('movieId', $movie->id)->where('createdBy', $actor->id)->delete();
    }

    public function recommend(User $actor, int $movieId, bool $recommend): void
    {
        if ($actor->authority === Authority::GeneralUser) {
            throw ApiException::forbidden();
        }
        $movie = $this->availableMovie($actor, $movieId, false);
        if ($movie->commonMovieFlag === YesNo::Yes) {
            throw new ApiException(['共通動画では利用できません。']);
        }

        DB::transaction(function () use ($actor, $movie, $recommend): void {
            if (! $recommend) {
                $movie->forceFill(['recommend' => 0, 'recommendDisplayOrder' => null, ...AuditStamp::updating($actor)])->save();
            } elseif ($movie->recommend !== YesNo::Yes) {
                $max = Movie::query()->where('companyId', $movie->companyId)->max('recommendDisplayOrder');
                $movie->forceFill(['recommend' => 1, 'recommendDisplayOrder' => (is_numeric($max) ? (int) $max : 0) + 1, ...AuditStamp::updating($actor)])->save();
            }
        });
    }

    public function delete(User $actor, int $movieId): void
    {
        $movie = Movie::query()->find($movieId);
        if (! $movie instanceof Movie) {
            throw ApiException::notFound();
        }
        if ((int) $movie->companyId !== (int) $actor->companyId) {
            throw ApiException::auth();
        }
        if ($movie->status === MovieStatus::Deleted) {
            throw new ApiException(['動画が削除されています。']);
        }
        if ($actor->authority !== Authority::SystemAdministrator && $movie->commonMovieFlag === YesNo::Yes) {
            throw ApiException::auth();
        }
        if ($actor->authority === Authority::GeneralUser && (int) $movie->createdBy !== (int) $actor->id) {
            throw ApiException::auth();
        }

        DB::transaction(function () use ($actor, $movie): void {
            $movie->forceFill(['status' => MovieStatus::Deleted->value, ...AuditStamp::updating($actor)])->save();
            foreach (['movieCompany', 'movieGroup', 'movieUser', 'movieTag', 'movieRating', 'movieGood', 'movieComment', 'movieViewHistory'] as $table) {
                DB::table($table)->where('movieId', $movie->id)->delete();
            }
            DB::table('relatedMovie')->where('movieId', $movie->id)->orWhere('relatedMovieId', $movie->id)->delete();
        });
    }

    private function availableMovie(User $actor, int $movieId, bool $allowCommon): Movie
    {
        $movie = Movie::query()->find($movieId);
        if (! $movie instanceof Movie) {
            throw ApiException::notFound();
        }
        if ((int) $movie->companyId !== (int) $actor->companyId) {
            throw ApiException::auth();
        }
        if ($movie->status === MovieStatus::Deleted) {
            throw new ApiException(['動画が削除されています。']);
        }
        if (! $allowCommon && $movie->commonMovieFlag === YesNo::Yes) {
            throw new ApiException(['共通動画では利用できません。']);
        }

        return $movie;
    }
}
