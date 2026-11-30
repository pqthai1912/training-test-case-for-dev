<?php

declare(strict_types=1);

namespace App\Enums;

enum UserStatus: int
{
    case Active = 0;
    case Disabled = 1;
}
