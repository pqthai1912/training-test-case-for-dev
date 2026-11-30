<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\Authority;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GroupController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        if (! $actor instanceof User) {
            throw ApiException::invalidToken();
        }
        $query = Group::query()->where('companyId', $actor->companyId);
        if ($request->filled('name')) {
            $query->where('name', 'like', '%'.$request->string('name')->toString().'%');
        }
        if ($actor->authority === Authority::GeneralUser && $request->string('needsAll', '0')->toString() !== '1') {
            $query->whereIn('id', $actor->groups()->pluck('group.id'));
        }
        $total = (clone $query)->count();
        $limit = max(1, min(100, $request->integer('limit', 100)));
        $page = max(1, $request->integer('offset', 1));
        $groups = $query->orderBy('displayOrder', $request->string('sort')->toString() === 'desc' ? 'desc' : 'asc')
            ->forPage($page, $limit)->get()
            ->map(fn (Group $group): array => ['id' => (string) $group->id, 'name' => $group->name, 'displayOrder' => (string) $group->displayOrder]);

        return response()->json($groups)->header('X-Total-Count', (string) $total);
    }
}
