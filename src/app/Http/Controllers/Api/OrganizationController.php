<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Services\OrganizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OrganizationController extends Controller
{
    public function __construct(private readonly OrganizationService $service) {}

    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        if (! $actor instanceof User) {
            throw ApiException::invalidToken();
        }
        $layerId = $request->filled('layerId') ? $request->integer('layerId') : null;
        $tree = $this->service->tree($actor, $layerId, $request->string('sort')->toString() === 'desc');
        $total = Organization::query()->where('companyId', $actor->companyId)->when($layerId !== null, fn ($query) => $query->where('layerId', $layerId))->count();

        return response()->json($tree)->header('X-Total-Count', (string) $total);
    }
}
