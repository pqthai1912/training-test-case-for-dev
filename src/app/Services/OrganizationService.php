<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class OrganizationService
{
    /** @return list<array<string, mixed>> */
    public function tree(User $actor, ?int $layerId, bool $descending): array
    {
        $organizations = Organization::query()
            ->with(['layer', 'parent'])
            ->where('companyId', $actor->companyId)
            ->when($layerId !== null, fn ($query) => $query->where('layerId', $layerId))
            ->orderBy('displayOrder', $descending ? 'desc' : 'asc')
            ->get();

        return array_values($this->children($organizations, null, []));
    }

    /** @return list<int> */
    public function descendantIds(User $actor): array
    {
        $all = Organization::query()->where('companyId', $actor->companyId)->get(['id', 'highOrganizationId']);
        $ids = [(int) $actor->organizationId];
        $frontier = $ids;
        while ($frontier !== []) {
            $next = $all->whereIn('highOrganizationId', $frontier)->pluck('id')->map(static fn (mixed $value): int => is_numeric($value) ? (int) $value : 0)->all();
            $next = array_values(array_diff($next, $ids));
            $ids = [...$ids, ...$next];
            $frontier = $next;
        }

        return $ids;
    }

    /**
     * @param  Collection<int, Organization>  $organizations
     * @param  list<int>  $visited
     * @return list<array<string, mixed>>
     */
    private function children(Collection $organizations, ?int $parentId, array $visited): array
    {
        return array_values($organizations
            ->filter(fn (Organization $organization): bool => $organization->highOrganizationId === $parentId)
            ->map(function (Organization $organization) use ($organizations, $visited): array {
                if (in_array((int) $organization->id, $visited, true)) {
                    throw new ApiException(['データ不整合のため処理を実行出来ませんでした。システム管理者にお問い合わせください。']);
                }
                $nextVisited = [...$visited, (int) $organization->id];
                $children = $this->children($organizations, (int) $organization->id, $nextVisited);

                return [
                    'id' => (string) $organization->id,
                    'name' => $organization->name,
                    'displayOrder' => (string) $organization->displayOrder,
                    'layer' => ['id' => (string) $organization->layer->id, 'name' => $organization->layer->name],
                    'highOrganizationId' => $organization->highOrganizationId === null ? null : (string) $organization->highOrganizationId,
                    'highOrganizationName' => $organization->parent?->name,
                    'lowOrganization' => $children === [] ? null : $children,
                ];
            })
            ->values()
            ->all());
    }
}
