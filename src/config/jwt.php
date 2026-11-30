<?php

declare(strict_types=1);

return [
    'secret' => env('JWT_SECRET', ''),
    'algorithm' => env('JWT_ALGORITHM', 'HS256'),
    'access_ttl_minutes' => (int) env('JWT_ACCESS_TTL', 120),
    'refresh_ttl_days' => (int) env('REFRESH_TOKEN_MAX_AGE', 14),
    'issuer' => env('APP_URL', 'http://train-test-case.local'),
];
