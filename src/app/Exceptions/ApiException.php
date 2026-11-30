<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class ApiException extends RuntimeException
{
    /** @param list<string> $errors */
    public function __construct(
        public readonly array $errors,
        public readonly int $status = 400,
    ) {
        parent::__construct($errors[0] ?? 'ERROR');
    }

    public static function auth(): self
    {
        return new self(['権限がありません。']);
    }

    public static function invalidToken(): self
    {
        return new self(['INVALID_TOKEN'], 401);
    }

    public static function forbidden(): self
    {
        return new self(['権限がないURLです'], 403);
    }

    public static function notFound(): self
    {
        return new self(['Not Found URL'], 404);
    }
}
