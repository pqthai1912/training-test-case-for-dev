<?php

declare(strict_types=1);

namespace App\Enums;

enum Authority: int
{
    case SystemAdministrator = 0;
    case OrganizationAdministrator = 1;
    case GeneralUser = 2;

    public function label(): string
    {
        return match ($this) {
            self::SystemAdministrator => 'システム管理者',
            self::OrganizationAdministrator => '管理者',
            self::GeneralUser => 'ユーザー',
        };
    }
}
