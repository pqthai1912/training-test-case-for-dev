<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;

final class MovieApiTest extends ApiTestCase
{
    public function test_like_and_unlike_are_idempotent(): void
    {
        $headers = $this->bearer();
        $this->withHeaders($headers)->postJson('/v1/movie/good/1')->assertCreated();
        $this->withHeaders($headers)->postJson('/v1/movie/good/1')->assertCreated();
        self::assertSame(1, DB::table('movieGood')->where('movieId', 1)->where('createdBy', 1)->count());
        $this->withHeaders($headers)->deleteJson('/v1/movie/good/1')->assertNoContent();
        $this->withHeaders($headers)->deleteJson('/v1/movie/good/1')->assertNoContent();
    }

    public function test_recommend_assigns_order_and_validates_input_and_authority(): void
    {
        $headers = $this->bearer('org-admin@example.test');
        $this->withHeaders($headers)->patchJson('/v1/movie/recommend/1', [])->assertStatus(400);
        $this->withHeaders($headers)->patchJson('/v1/movie/recommend/1', ['recommend' => '1'])->assertNoContent();
        $this->assertDatabaseHas('movie', ['id' => 1, 'recommend' => 1, 'recommendDisplayOrder' => 3]);
        $this->withHeaders($this->bearer('user@example.test'))->patchJson('/v1/movie/recommend/1', ['recommend' => '0'])->assertForbidden();
    }

    public function test_delete_is_logical_and_removes_link_tables(): void
    {
        $headers = $this->bearer();
        $this->withHeaders($headers)->deleteJson('/v1/movie/1')->assertNoContent();
        $this->assertDatabaseHas('movie', ['id' => 1, 'status' => 2]);
        $this->assertDatabaseMissing('movieGroup', ['movieId' => 1]);
        $this->assertDatabaseMissing('movieUser', ['movieId' => 1]);
        $this->assertDatabaseMissing('relatedMovie', ['movieId' => 1]);
        $this->assertDatabaseMissing('movieGood', ['movieId' => 1]);
        $this->assertDatabaseMissing('movieComment', ['movieId' => 1]);
        $this->assertDatabaseMissing('movieViewHistory', ['movieId' => 1]);
        $this->withHeaders($headers)->deleteJson('/v1/movie/1')->assertStatus(400);
    }

    public function test_common_movie_rules_and_cross_company_access_are_enforced(): void
    {
        $this->withHeaders($this->bearer())->postJson('/v1/movie/good/3')->assertStatus(400);
        DB::table('company')->insert(['id' => 99, 'name' => '別会社', 'userNumber' => 1, 'skillPaletteFlag' => 0, 'createdAt' => now(), 'createdBy' => 1, 'createdUserName' => 'system', 'updatedAt' => now(), 'updatedBy' => 1, 'updatedUserName' => 'system']);
        DB::table('movie')->where('id', 1)->update(['companyId' => 99]);
        $this->withHeaders($this->bearer())->postJson('/v1/movie/good/1')->assertStatus(400);
    }
}
