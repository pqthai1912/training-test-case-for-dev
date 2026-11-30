<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\CreateUserData;
use App\DTO\UpdateUserData;
use App\Enums\Authority;
use App\Enums\ConvertingStatus;
use App\Enums\MovieStatus;
use App\Enums\UserStatus;
use App\Exceptions\ApiException;
use App\Models\Company;
use App\Models\Group;
use App\Models\Movie;
use App\Models\Organization;
use App\Models\User;
use App\Repositories\UserRepositoryInterface;
use App\Support\AuditStamp;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final readonly class UserService
{
    public function __construct(private UserRepositoryInterface $users) {}

    public function create(User $actor, CreateUserData $data): User
    {
        $this->assertCreateAllowed($actor, $data);

        return DB::transaction(function () use ($actor, $data): User {
            $user = User::query()->create([
                'authority' => $data->authority,
                'name' => $data->name,
                'email' => $data->email,
                'password' => Hash::make($data->password),
                'salt' => Str::random(10),
                'status' => UserStatus::Active->value,
                'imagePath' => null,
                'organizationId' => $data->organizationId,
                'companyId' => $actor->companyId,
                'adminFlag' => $data->adminFlag,
                'mailDeliveryPermit' => $data->mailDeliveryPermit,
                'passwordUpdatedAt' => CarbonImmutable::now('UTC'),
                ...AuditStamp::creating($actor),
            ]);

            if ($data->image instanceof UploadedFile) {
                $user->imagePath = $this->storeImage($data->image, (int) $user->id);
                $user->forceFill(AuditStamp::updating($actor))->save();
            }

            $this->replaceGroups($user, $data->userGroupIds, $data->defaultPublicGroupIds, $actor);
            $this->grantMovies($user, $data->userGroupIds, $actor);

            return $user;
        });
    }

    public function update(User $actor, User $target, UpdateUserData $data): void
    {
        $this->assertUpdateAllowed($actor, $target, $data);

        DB::transaction(function () use ($actor, $target, $data): void {
            $changes = ['name' => $data->name, 'email' => $data->email, ...AuditStamp::updating($actor)];
            if ($data->password !== null) {
                $changes['password'] = Hash::make($data->password);
                $changes['salt'] = Str::random(10);
                $changes['passwordUpdatedAt'] = CarbonImmutable::now('UTC');
            }
            if ($data->image instanceof UploadedFile) {
                if (is_string($target->imagePath) && $target->imagePath !== '') {
                    Storage::disk('public')->delete($target->imagePath);
                }
                $changes['imagePath'] = $this->storeImage($data->image, (int) $target->id);
            } elseif ($data->deleteImage) {
                if (is_string($target->imagePath) && $target->imagePath !== '') {
                    Storage::disk('public')->delete($target->imagePath);
                }
                $changes['imagePath'] = null;
            }

            if (! $data->myPage) {
                $changes['authority'] = $data->authority;
                $changes['organizationId'] = $data->organizationId;
                if ($data->adminFlag !== null) {
                    $changes['adminFlag'] = $data->adminFlag;
                }
                if ($data->mailDeliveryPermit !== null) {
                    $changes['mailDeliveryPermit'] = $data->mailDeliveryPermit;
                }
            }

            $target->forceFill($changes)->save();

            if (! $data->myPage) {
                $this->replaceGroups($target, $data->userGroupIds, $data->defaultPublicGroupIds, $actor);
                DB::table('movieUser')->where('userId', $target->id)->whereNotNull('movieGroupId')->delete();
                $this->grantGroupMovies($target, $data->userGroupIds, $actor);
            }
        });
    }

    public function delete(User $actor, User $target): void
    {
        if ((int) $actor->companyId !== (int) $target->companyId) {
            throw ApiException::auth();
        }
        if ($actor->authority !== Authority::SystemAdministrator && $target->authority === Authority::SystemAdministrator) {
            throw ApiException::auth();
        }

        DB::transaction(function () use ($actor, $target): void {
            $target->forceFill(['status' => UserStatus::Disabled->value, ...AuditStamp::updating($actor)])->save();
            DB::table('refreshToken')->where('userId', $target->id)->delete();
        });
    }

    /** @return array{user: User, movies: Collection<int, Movie>, actor: User} */
    public function detail(User $actor, int $id): array
    {
        $target = $this->users->findActive($id);
        if (! $target instanceof User) {
            throw ApiException::notFound();
        }
        if ((int) $target->companyId !== (int) $actor->companyId) {
            throw ApiException::auth();
        }
        if ($target->authority === Authority::SystemAdministrator && (int) $target->id !== (int) $actor->id) {
            throw ApiException::auth();
        }
        if ($actor->authority === Authority::GeneralUser && (int) $target->id !== (int) $actor->id) {
            throw ApiException::auth();
        }

        $target->load(['organization', 'groups' => fn ($query) => $query->orderBy('displayOrder'), 'defaultPublicGroups' => fn ($query) => $query->orderBy('displayOrder')]);
        $movies = Movie::query()
            ->with(['goods', 'comments', 'views'])
            ->where('createdBy', $target->id)
            ->when(
                (int) $target->id === (int) $actor->id,
                fn ($query) => $query->where('status', '!=', MovieStatus::Deleted->value),
                fn ($query) => $query->where('status', MovieStatus::Active->value)->where('convertingStatus', ConvertingStatus::Complete->value),
            )
            ->orderBy('createdAt')
            ->get();

        return ['user' => $target, 'movies' => $movies, 'actor' => $actor];
    }

    private function assertCreateAllowed(User $actor, CreateUserData $data): void
    {
        if ($actor->authority === Authority::GeneralUser || ($actor->authority !== Authority::SystemAdministrator && $data->authority === 0)) {
            throw ApiException::auth();
        }
        $this->assertReferences($actor, $data->organizationId, [...$data->userGroupIds, ...$data->defaultPublicGroupIds]);
        if ($this->users->emailExists($data->email)) {
            throw new ApiException(['すでに使用されているEメールです。']);
        }

        $company = Company::query()->findOrFail($actor->companyId);
        $activeUsers = User::query()->where('companyId', $actor->companyId)->where('status', 0)->where('authority', '!=', 0)->count();
        if ($data->authority !== 0 && $activeUsers >= (int) $company->userNumber) {
            throw new ApiException(['作成可能なユーザ数の上限を超えています。']);
        }
    }

    private function assertUpdateAllowed(User $actor, User $target, UpdateUserData $data): void
    {
        if ((int) $actor->companyId !== (int) $target->companyId) {
            throw ApiException::auth();
        }
        if ($data->myPage) {
            if ((int) $actor->id !== (int) $target->id || $data->authority !== null || $data->organizationId !== null || $data->adminFlag !== null || $data->mailDeliveryPermit !== null) {
                throw ApiException::auth();
            }
        } else {
            if ($actor->authority === Authority::GeneralUser) {
                throw ApiException::auth();
            }
            if ($data->authority === null) {
                throw new ApiException(['「権限」は入力必須です。']);
            }
            if ($data->organizationId === null) {
                throw new ApiException(['「所属」は入力必須です。']);
            }
            if ($actor->authority === Authority::OrganizationAdministrator && ($target->authority === Authority::SystemAdministrator || $data->authority === 0 || $data->adminFlag !== null || $data->mailDeliveryPermit !== null)) {
                throw ApiException::auth();
            }
            if ($actor->authority === Authority::SystemAdministrator && ($data->adminFlag === null || $data->mailDeliveryPermit === null)) {
                throw new ApiException(['「管理者フラグ」「メール配信許可フラグ」は入力必須です。']);
            }
            $this->assertReferences($actor, $data->organizationId, [...$data->userGroupIds, ...$data->defaultPublicGroupIds]);
        }
        if ($this->users->emailExists($data->email, (int) $target->id)) {
            throw new ApiException(['すでに使用されているEメールです。']);
        }
    }

    /** @param list<int> $groupIds */
    private function assertReferences(User $actor, ?int $organizationId, array $groupIds): void
    {
        $organizationValid = $organizationId !== null && Organization::query()->whereKey($organizationId)->where('companyId', $actor->companyId)->exists();
        if (! $organizationValid) {
            throw ApiException::auth();
        }
        $uniqueIds = array_values(array_unique($groupIds));
        if ($uniqueIds !== [] && Group::query()->whereIn('id', $uniqueIds)->where('companyId', $actor->companyId)->count() !== count($uniqueIds)) {
            throw ApiException::auth();
        }
    }

    private function storeImage(UploadedFile $image, int $userId): string
    {
        $extension = strtolower((string) $image->getClientOriginalExtension());
        $path = $image->storeAs("user/{$userId}", 'image_'.CarbonImmutable::now('UTC')->format('YmdHis').'.'.$extension, 'public');
        if (! is_string($path)) {
            throw new ApiException(['アップロード先への格納が失敗しました。']);
        }

        return $path;
    }

    /**
     * @param  list<int>  $groupIds
     * @param  list<int>  $defaultGroupIds
     */
    private function replaceGroups(User $user, array $groupIds, array $defaultGroupIds, User $actor): void
    {
        DB::table('userGroup')->where('userId', $user->id)->delete();
        DB::table('defaultPublicGroup')->where('userId', $user->id)->delete();
        foreach (array_unique($groupIds) as $groupId) {
            DB::table('userGroup')->insert(['userId' => $user->id, 'groupId' => $groupId, ...AuditStamp::creating($actor)]);
        }
        foreach (array_unique($defaultGroupIds) as $groupId) {
            DB::table('defaultPublicGroup')->insert(['userId' => $user->id, 'groupId' => $groupId, ...AuditStamp::creating($actor)]);
        }
    }

    /** @param list<int> $groupIds */
    private function grantMovies(User $user, array $groupIds, User $actor): void
    {
        $movieCompanies = DB::table('movieCompany')->where('companyId', $user->companyId)->get();
        foreach ($movieCompanies as $link) {
            DB::table('movieUser')->insert(['movieId' => $link->movieId, 'userId' => $user->id, 'movieCompanyId' => $link->id, 'movieGroupId' => null, ...AuditStamp::creating($actor)]);
        }
        $publicMovies = DB::table('movie')->where('companyId', $user->companyId)->where('publicFlag', 1)->get();
        foreach ($publicMovies as $movie) {
            DB::table('movieUser')->insert(['movieId' => $movie->id, 'userId' => $user->id, 'movieCompanyId' => null, 'movieGroupId' => null, ...AuditStamp::creating($actor)]);
        }
        $this->grantGroupMovies($user, $groupIds, $actor);
    }

    /** @param list<int> $groupIds */
    private function grantGroupMovies(User $user, array $groupIds, User $actor): void
    {
        if ($groupIds === []) {
            return;
        }
        $links = DB::table('movieGroup')->join('movie', 'movie.id', '=', 'movieGroup.movieId')
            ->whereIn('movieGroup.groupId', $groupIds)
            ->where('movie.companyId', $user->companyId)
            ->where('movie.publicFlag', '!=', 1)
            ->select('movieGroup.id', 'movieGroup.movieId')
            ->get();
        foreach ($links as $link) {
            DB::table('movieUser')->insert(['movieId' => $link->movieId, 'userId' => $user->id, 'movieCompanyId' => null, 'movieGroupId' => $link->id, ...AuditStamp::creating($actor)]);
        }
    }
}
