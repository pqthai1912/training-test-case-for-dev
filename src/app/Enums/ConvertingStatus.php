<?php

declare(strict_types=1);

namespace App\Enums;

enum ConvertingStatus: int
{
    case Pending = 0;
    case Complete = 1;
    case Uploading = 10;
    case UploadCancelled = 11;
    case UploadFailed = 12;
    case UploadExpired = 13;
    case Converting = 20;
    case ConvertingFailed = 21;
}
