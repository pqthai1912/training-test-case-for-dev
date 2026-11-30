<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MovieService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MovieController extends Controller
{
    public function __construct(private readonly MovieService $service) {}

    public function like(Request $request, int $movieId): JsonResponse
    {
        $good = $this->service->like($this->actor($request), $movieId);

        return response()->json(['id' => (string) $good->id], 201);
    }

    public function unlike(Request $request, int $movieId): JsonResponse
    {
        $this->service->unlike($this->actor($request), $movieId);

        return response()->json(null, 204);
    }

    public function recommend(Request $request, int $id): JsonResponse
    {
        $recommend = $request->string('recommend')->toString();
        if (! $request->has('recommend') || ! in_array($recommend, ['0', '1'], true)) {
            throw new ApiException(['定義されていない入力です。(おすすめ)']);
        }
        $this->service->recommend($this->actor($request), $id, $recommend === '1');

        return response()->json(null, 204);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->delete($this->actor($request), $id);

        return response()->json(null, 204);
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
