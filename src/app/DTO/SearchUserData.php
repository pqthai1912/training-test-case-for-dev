<?php

declare(strict_types=1);

namespace App\DTO;

use Illuminate\Http\Request;

final readonly class SearchUserData
{
    /** @param list<int> $organizationIds */
    public function __construct(
        public ?int $authority,
        public ?string $name,
        public ?string $email,
        public array $organizationIds,
        public bool $needsAllAuth,
        public int $limit,
        public int $page,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $organizations = $request->input('organizationId', []);
        if (! is_array($organizations)) {
            $organizations = [$organizations];
        }

        return new self(
            authority: $request->filled('authority') ? $request->integer('authority') : null,
            name: $request->filled('name') ? $request->string('name')->toString() : null,
            email: $request->filled('email') ? $request->string('email')->toString() : null,
            organizationIds: array_values(array_map(static fn (mixed $value): int => is_numeric($value) ? (int) $value : 0, $organizations)),
            needsAllAuth: $request->string('needsAllAuth', '0')->toString() === '1',
            limit: max(1, min(100, $request->integer('limit', 100))),
            page: max(1, $request->integer('offset', 1)),
        );
    }
}
