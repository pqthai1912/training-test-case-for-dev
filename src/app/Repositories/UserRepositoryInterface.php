<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTO\SearchUserData;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    /** @return LengthAwarePaginator<int, User> */
    public function search(User $actor, SearchUserData $criteria): LengthAwarePaginator;

    public function findActive(int $id): ?User;

    public function emailExists(string $email, ?int $exceptId = null): bool;
}
