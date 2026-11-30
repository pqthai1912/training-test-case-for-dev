<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTO\SearchUserData;
use App\Enums\Authority;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class EloquentUserRepository implements UserRepositoryInterface
{
    public function search(User $actor, SearchUserData $criteria): LengthAwarePaginator
    {
        $query = User::query()
            ->with('organization')
            ->where('companyId', $actor->companyId)
            ->where('status', UserStatus::Active->value);

        if (! $criteria->needsAllAuth) {
            $query->where('authority', '!=', Authority::SystemAdministrator->value);
        }
        if ($criteria->authority !== null) {
            $query->where('authority', $criteria->authority);
        }
        if ($criteria->name !== null) {
            $query->where('name', 'like', '%'.$criteria->name.'%');
        }
        if ($criteria->email !== null) {
            $query->where('email', $criteria->email);
        }
        if ($criteria->organizationIds !== []) {
            $query->whereIn('organizationId', $criteria->organizationIds);
        }

        return $query->orderBy('id')->paginate(
            perPage: $criteria->limit,
            pageName: 'offset',
            page: $criteria->page,
        );
    }

    public function findActive(int $id): ?User
    {
        return User::query()
            ->whereKey($id)
            ->where('status', UserStatus::Active->value)
            ->first();
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        return User::query()
            ->where('email', $email)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }
}
