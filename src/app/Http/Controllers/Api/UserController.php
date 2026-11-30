<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\DTO\SearchUserData;
use App\Enums\Authority;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserDetailResource;
use App\Http\Resources\UserListResource;
use App\Models\User;
use App\Repositories\UserRepositoryInterface;
use App\Services\OrganizationService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class UserController extends Controller
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly UserService $service,
        private readonly OrganizationService $organizations,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $actor = $this->actor($request);
        $criteria = SearchUserData::fromRequest($request);
        if ($criteria->needsAllAuth && $actor->authority === Authority::GeneralUser) {
            throw ApiException::auth();
        }
        $page = $this->users->search($actor, $criteria);
        $items = collect($page->items())->map(fn (User $user): array => (new UserListResource($user))->resolve($request))->all();

        return response()->json($items)->header('X-Total-Count', (string) $page->total());
    }

    public function store(CreateUserRequest $request): JsonResponse
    {
        $actor = $this->actor($request);
        $this->authorize('create', User::class);
        $user = $this->service->create($actor, $request->toDto());

        return response()->json(['id' => (string) $user->id], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $payload = $this->service->detail($this->actor($request), $id);

        return response()->json((new UserDetailResource($payload))->resolve($request));
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $actor = $this->actor($request);
        $target = $this->users->findActive($id);
        if (! $target instanceof User) {
            throw ApiException::notFound();
        }
        $this->authorize('update', $target);
        $this->service->update($actor, $target, $request->toDto());

        return response()->json(null, 204);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $actor = $this->actor($request);
        $target = $this->users->findActive($id);
        if (! $target instanceof User) {
            throw ApiException::notFound();
        }
        $this->authorize('delete', $target);
        $this->service->delete($actor, $target);

        return response()->json(null, 204);
    }

    public function withOrganization(Request $request): JsonResponse
    {
        $actor = $this->actor($request);
        if ($actor->authority === Authority::GeneralUser && $actor->adminFlag->value !== 1) {
            throw ApiException::auth();
        }
        $ids = $this->organizations->descendantIds($actor);
        $criteria = new SearchUserData(null, null, null, $ids, false, 100, 1);
        $page = $this->users->search($actor, $criteria);
        $items = collect($page->items())->map(fn (User $user): array => (new UserListResource($user))->resolve($request))->all();

        return response()->json($items)->header('X-Total-Count', (string) $page->total());
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        if (! $actor instanceof User) {
            throw ApiException::invalidToken();
        }

        return $actor;
    }
}
