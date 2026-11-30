<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Movie;
use App\Models\User;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

final class UserDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $resource = $this->resource;
        if (! is_array($resource)) {
            throw new LogicException('User detail resource must be an array.');
        }
        $user = $resource['user'] ?? null;
        $actor = $resource['actor'] ?? null;
        $movies = $resource['movies'] ?? null;
        if (! $user instanceof User || ! $actor instanceof User || ! is_iterable($movies)) {
            throw new LogicException('User detail resource has an invalid shape.');
        }

        $movieItems = [];
        foreach ($movies as $movie) {
            if (! $movie instanceof Movie) {
                throw new LogicException('User detail movies must contain Movie models.');
            }
            $movieItems[] = $this->movie($movie, $actor);
        }

        return [
            'user' => [
                'id' => (string) $user->id,
                'authority' => (string) $user->authority->value,
                'name' => $user->name,
                'email' => $user->email,
                'status' => (string) $user->status->value,
                'imagePath' => MediaUrl::fromPath($user->imagePath),
                'adminFlag' => (string) $user->adminFlag->value,
                'mailDeliveryPermit' => (string) $user->mailDeliveryPermit->value,
                'organization' => [
                    'id' => (string) $user->organization->id,
                    'name' => $user->organization->name,
                    'displayOrder' => (string) $user->organization->displayOrder,
                    'highOrganizationId' => $user->organization->highOrganizationId === null ? null : (string) $user->organization->highOrganizationId,
                    'layerId' => (string) $user->organization->layerId,
                ],
                'userGroup' => $user->groups->map(fn ($group): array => [
                    'id' => (string) $group->pivot->id,
                    'group' => ['id' => (string) $group->id, 'name' => $group->name, 'displayOrder' => (string) $group->displayOrder],
                ])->values()->all(),
                'defaultPublicGroup' => $user->defaultPublicGroups->map(fn ($group): array => [
                    'id' => (string) $group->pivot->id,
                    'group' => ['id' => (string) $group->id, 'name' => $group->name, 'displayOrder' => (string) $group->displayOrder],
                ])->values()->all(),
            ],
            'userMovie' => $movieItems,
        ];
    }

    /** @return array<string, mixed> */
    private function movie(Movie $movie, User $actor): array
    {
        return [
            'playedMovie' => $movie->views->contains('createdBy', $actor->id) ? '1' : '0',
            'yourGood' => $movie->goods->contains('createdBy', $actor->id) ? '1' : '0',
            'movieViewCount' => (string) $movie->views->count(),
            'movieGoodCount' => (string) $movie->goods->count(),
            'movieCommentCount' => (string) $movie->comments->count(),
            'movie' => [
                'id' => (string) $movie->id,
                'title' => $movie->title,
                'description' => $movie->description,
                'type' => $movie->type === null ? null : (string) $movie->type,
                'status' => (string) $movie->status->value,
                'convertingStatus' => (string) $movie->convertingStatus->value,
                'moviePath' => MediaUrl::fromPath($movie->moviePath),
                'thumbnailPath' => MediaUrl::fromPath($movie->thumbnailPath),
                'recommend' => (string) $movie->recommend->value,
                'recommendDisplayOrder' => $movie->recommendDisplayOrder === null ? null : (string) $movie->recommendDisplayOrder,
                'commonMovieFlag' => (string) $movie->commonMovieFlag->value,
                'createdAt' => $movie->createdAt->toIso8601String(),
                'updatedAt' => $movie->updatedAt->toIso8601String(),
            ],
        ];
    }
}
