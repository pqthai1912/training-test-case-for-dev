<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;

final class AuthApiTest extends ApiTestCase
{
    public function test_login_returns_profile_and_tokens(): void
    {
        $this->postJson('/v1/auth/login', ['email' => 'system-admin@example.test', 'password' => 'DemoPass123!'])
            ->assertOk()
            ->assertJsonPath('email', 'system-admin@example.test')
            ->assertJsonPath('authority', '0')
            ->assertJsonStructure(['token' => ['accessToken', 'refreshToken'], 'company', 'organization']);
    }

    public function test_invalid_credentials_and_disabled_user_are_rejected(): void
    {
        $this->postJson('/v1/auth/login', ['email' => 'system-admin@example.test', 'password' => 'wrong'])
            ->assertStatus(400)->assertJsonStructure(['errors']);

        DB::table('user')->where('email', 'user@example.test')->update(['status' => 1]);
        $this->postJson('/v1/auth/login', ['email' => 'user@example.test', 'password' => 'DemoPass123!'])
            ->assertStatus(400)->assertJsonStructure(['errors']);
    }

    public function test_refresh_expiration_and_logout_idempotency(): void
    {
        $tokens = $this->login();
        DB::table('refreshToken')->where('refreshToken', $tokens['refreshToken'])->update(['updatedAt' => now('UTC')->subDays(15)]);
        $this->postJson('/v1/auth/refreshToken', ['refreshToken' => $tokens['refreshToken']])->assertUnauthorized();

        $tokens = $this->login();
        $headers = ['Authorization' => 'Bearer '.$tokens['accessToken']];
        $this->postJson('/v1/auth/logout', ['refreshToken' => $tokens['refreshToken']], $headers)->assertNoContent();
        $this->postJson('/v1/auth/logout', ['refreshToken' => $tokens['refreshToken']], $headers)->assertNoContent();
    }

    public function test_refresh_token_cannot_be_logged_out_by_another_user(): void
    {
        $system = $this->login();
        $other = $this->login('org-admin@example.test');

        $this->postJson('/v1/auth/logout', ['refreshToken' => $system['refreshToken']], ['Authorization' => 'Bearer '.$other['accessToken']])
            ->assertUnauthorized()->assertJson(['errors' => ['INVALID_TOKEN']]);
    }

    public function test_missing_and_invalid_access_tokens_are_rejected(): void
    {
        $this->getJson('/v1/user')->assertUnauthorized();
        $this->withHeader('Authorization', 'Bearer invalid')->getJson('/v1/user')->assertUnauthorized();
    }
}
