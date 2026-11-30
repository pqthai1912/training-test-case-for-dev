<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Authority;
use App\Enums\UserStatus;
use App\Enums\YesNo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Authority $authority
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $salt
 * @property UserStatus $status
 * @property string|null $imagePath
 * @property int $organizationId
 * @property int $companyId
 * @property Carbon|null $lastLoginAt
 * @property Carbon|null $passwordUpdatedAt
 * @property YesNo $adminFlag
 * @property YesNo $mailDeliveryPermit
 * @property Carbon $createdAt
 * @property Carbon $updatedAt
 * @property-read Company $company
 * @property-read Organization $organization
 * @property-read Collection<int, Group> $groups
 * @property-read Collection<int, Group> $defaultPublicGroups
 */
final class User extends Authenticatable
{
    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    /** @var string */
    protected $table = 'user';

    /** @var list<string> */
    protected $guarded = [];

    /** @var list<string> */
    protected $hidden = ['password', 'salt'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'authority' => Authority::class,
            'status' => UserStatus::class,
            'adminFlag' => YesNo::class,
            'mailDeliveryPermit' => YesNo::class,
            'lastLoginAt' => 'datetime',
            'passwordUpdatedAt' => 'datetime',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'companyId');
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organizationId');
    }

    /** @return BelongsToMany<Group, $this> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'userGroup', 'userId', 'groupId')->withPivot('id');
    }

    /** @return BelongsToMany<Group, $this> */
    public function defaultPublicGroups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'defaultPublicGroup', 'userId', 'groupId')->withPivot('id');
    }

    /** @return HasMany<Movie, $this> */
    public function movies(): HasMany
    {
        return $this->hasMany(Movie::class, 'createdBy');
    }
}
