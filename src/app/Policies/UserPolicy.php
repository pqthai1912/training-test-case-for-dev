<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Authority;
use App\Models\User;

final class UserPolicy
{
    public function create(User $actor): bool
    {
        return $actor->authority !== Authority::GeneralUser;
    }

    public function update(User $actor, User $target): bool
    {
        return (int) $actor->companyId === (int) $target->companyId;
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->authority !== Authority::GeneralUser && (int) $actor->companyId === (int) $target->companyId;
    }
}
