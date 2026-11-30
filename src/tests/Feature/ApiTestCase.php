<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /** @return array{accessToken: string, refreshToken: string} */
    protected function login(string $email = 'system-admin@example.test'): array
    {
        /** @var array{token: array{accessToken: string, refreshToken: string}} $payload */
        $payload = $this->postJson('/v1/auth/login', ['email' => $email, 'password' => 'DemoPass123!'])
            ->assertOk()
            ->json();

        return $payload['token'];
    }

    /** @return array<string, string> */
    protected function bearer(string $email = 'system-admin@example.test'): array
    {
        return ['Authorization' => 'Bearer '.$this->login($email)['accessToken']];
    }
}
