<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class UserApiTest extends ApiTestCase
{
    public function test_user_detail_serializes_groups_and_movie_metrics_as_strings(): void
    {
        $this->withHeaders($this->bearer())->getJson('/v1/user/3')
            ->assertOk()
            ->assertJsonPath('user.email', 'user@example.test')
            ->assertJsonPath('user.userGroup.0.group.name', '営業チーム')
            ->assertJsonPath('userMovie.0.movie.id', '1')
            ->assertJsonPath('userMovie.0.movieViewCount', '1')
            ->assertJsonPath('userMovie.0.movieGoodCount', '1')
            ->assertJsonPath('userMovie.0.movieCommentCount', '1');
    }

    public function test_search_is_paginated_filtered_and_has_total_header(): void
    {
        $response = $this->withHeaders($this->bearer())->getJson('/v1/user?name=組織&needsAllAuth=1&limit=1&offset=1');
        $response->assertOk()->assertHeader('X-Total-Count', '1')->assertJsonCount(1)->assertJsonPath('0.email', 'org-admin@example.test');
        $this->withHeaders($this->bearer())->getJson('/v1/user?authority=2&needsAllAuth=1')->assertJsonCount(1)->assertJsonPath('0.authority', '2');
    }

    public function test_general_user_cannot_request_all_authorities_or_other_user_detail(): void
    {
        $headers = $this->bearer('user@example.test');
        $this->withHeaders($headers)->getJson('/v1/user?needsAllAuth=1')->assertStatus(400);
        $this->withHeaders($headers)->getJson('/v1/user/1')->assertStatus(400);
    }

    public function test_system_admin_can_create_update_and_logically_delete_user(): void
    {
        $headers = $this->bearer();
        $created = $this->withHeaders($headers)->postJson('/v1/user', [
            'authority' => 2, 'name' => 'テスト利用者', 'email' => 'created@example.test', 'password' => 'StrongPass123!',
            'organizationId' => 2, 'adminFlag' => 0, 'mailDeliveryPermit' => 1, 'userGroupIdList' => [1], 'defaultPublicGroupIdList' => [1],
        ])->assertCreated()->json('id');

        $this->withHeaders($headers)->putJson('/v1/user/'.$created, [
            'authority' => 2, 'name' => '更新利用者', 'email' => 'updated@example.test', 'organizationId' => 2,
            'adminFlag' => 0, 'mailDeliveryPermit' => 1, 'userGroupIdList' => [], 'defaultPublicGroupIdList' => [],
        ])->assertNoContent();
        $this->assertDatabaseHas('user', ['id' => $created, 'name' => '更新利用者']);

        $this->withHeaders($headers)->deleteJson('/v1/user/'.$created)->assertNoContent();
        $this->assertDatabaseHas('user', ['id' => $created, 'status' => 1]);
        $this->withHeaders($headers)->getJson('/v1/user/'.$created)->assertNotFound();
    }

    public function test_profile_image_is_validated_stored_and_can_be_removed(): void
    {
        Storage::fake('public');
        $headers = $this->bearer();
        $created = $this->withHeaders($headers)->post('/v1/user', [
            'authority' => 2,
            'name' => '画像利用者',
            'email' => 'image@example.test',
            'password' => 'StrongPass123!',
            'organizationId' => 2,
            'adminFlag' => 0,
            'mailDeliveryPermit' => 1,
            'imageFile' => UploadedFile::fake()->image('avatar.png', 120, 120),
        ])->assertCreated()->json('id');

        $path = DB::table('user')->where('id', $created)->value('imagePath');
        self::assertIsString($path);
        Storage::disk('public')->assertExists($path);

        $this->withHeaders($headers)->put('/v1/user/'.$created, [
            'authority' => 2,
            'name' => '画像利用者',
            'email' => 'image@example.test',
            'organizationId' => 2,
            'adminFlag' => 0,
            'mailDeliveryPermit' => 1,
            'needsImageDelete' => 1,
        ])->assertNoContent();
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseHas('user', ['id' => $created, 'imagePath' => null]);
    }

    public function test_duplicate_email_validation_priority_and_user_limit_are_enforced(): void
    {
        $headers = $this->bearer();
        $valid = ['authority' => 2, 'name' => '利用者', 'email' => 'system-admin@example.test', 'password' => 'StrongPass123!', 'organizationId' => 2];
        $this->withHeaders($headers)->postJson('/v1/user', $valid)->assertStatus(400)->assertJsonStructure(['errors']);
        $this->withHeaders($headers)->postJson('/v1/user', [...$valid, 'name' => '', 'email' => 'new@example.test'])->assertStatus(400)->assertJsonCount(1, 'errors');

        DB::table('company')->where('id', 1)->update(['userNumber' => 2]);
        $this->withHeaders($headers)->postJson('/v1/user', [...$valid, 'email' => 'limit@example.test'])->assertStatus(400)->assertJsonStructure(['errors']);
    }

    public function test_authority_matrix_and_company_isolation_are_enforced(): void
    {
        $orgHeaders = $this->bearer('org-admin@example.test');
        $this->withHeaders($orgHeaders)->postJson('/v1/user', [
            'authority' => 0, 'name' => '禁止', 'email' => 'blocked@example.test', 'password' => 'StrongPass123!', 'organizationId' => 2,
        ])->assertStatus(400);

        DB::table('company')->insert(['id' => 2, 'name' => '別会社', 'userNumber' => 10, 'skillPaletteFlag' => 0, 'createdAt' => now(), 'createdBy' => 1, 'createdUserName' => 'system', 'updatedAt' => now(), 'updatedBy' => 1, 'updatedUserName' => 'system']);
        DB::table('layer')->insert(['id' => 3, 'name' => '別本部', 'highLayerId' => null, 'companyId' => 2, 'createdAt' => now(), 'createdBy' => 1, 'createdUserName' => 'system', 'updatedAt' => now(), 'updatedBy' => 1, 'updatedUserName' => 'system']);
        DB::table('organization')->insert(['id' => 4, 'name' => '別組織', 'displayOrder' => 1, 'highOrganizationId' => null, 'companyId' => 2, 'layerId' => 3, 'createdAt' => now(), 'createdBy' => 1, 'createdUserName' => 'system', 'updatedAt' => now(), 'updatedBy' => 1, 'updatedUserName' => 'system']);
        DB::table('user')->where('id', 3)->update(['companyId' => 2, 'organizationId' => 4]);
        $this->withHeaders($this->bearer())->getJson('/v1/user/3')->assertStatus(400);
    }

    public function test_organization_tree_group_search_and_descendants_are_returned(): void
    {
        $headers = $this->bearer('org-admin@example.test');
        $this->withHeaders($headers)->getJson('/v1/organization')->assertOk()->assertHeader('X-Total-Count', '3')->assertJsonPath('0.lowOrganization.0.name', '開発部');
        $this->withHeaders($headers)->getJson('/v1/group?name=開発')->assertOk()->assertJsonCount(1);
        $this->withHeaders($headers)->getJson('/v1/user/organization')->assertOk()->assertHeader('X-Total-Count', '1');
    }
}
