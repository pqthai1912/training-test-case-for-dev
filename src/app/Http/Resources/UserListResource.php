<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
final class UserListResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'authority' => (string) $this->authority->value,
            'name' => $this->name,
            'email' => $this->email,
            'status' => (string) $this->status->value,
            'imagePath' => MediaUrl::fromPath($this->imagePath),
            'adminFlag' => (string) $this->adminFlag->value,
            'lastLoginAt' => $this->lastLoginAt?->toIso8601String(),
            'passwordUpdatedAt' => $this->passwordUpdatedAt?->toIso8601String(),
            'createdAt' => $this->createdAt->toIso8601String(),
            'updatedAt' => $this->updatedAt->toIso8601String(),
            'organization' => [
                'id' => (string) $this->organization->id,
                'name' => $this->organization->name,
                'displayOrder' => (string) $this->organization->displayOrder,
                'highOrganizationId' => $this->organization->highOrganizationId === null ? null : (string) $this->organization->highOrganizationId,
                'layerId' => (string) $this->organization->layerId,
            ],
        ];
    }
}
