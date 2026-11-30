<?php

declare(strict_types=1);

namespace App\DTO;

use Illuminate\Http\UploadedFile;

final readonly class CreateUserData
{
    /**
     * @param  list<int>  $userGroupIds
     * @param  list<int>  $defaultPublicGroupIds
     */
    public function __construct(
        public int $authority,
        public string $name,
        public string $email,
        public string $password,
        public ?UploadedFile $image,
        public int $organizationId,
        public int $adminFlag,
        public int $mailDeliveryPermit,
        public array $userGroupIds,
        public array $defaultPublicGroupIds,
    ) {}
}
