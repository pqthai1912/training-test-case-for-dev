<?php

declare(strict_types=1);

namespace App\Enums;

enum MovieStatus: int
{
    case Active = 0;
    case Disabled = 1;
    case Deleted = 2;
}
