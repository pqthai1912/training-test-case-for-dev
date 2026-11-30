<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $companyId = DB::table('company')->insertGetId([
                'name' => 'デモ株式会社',
                'userNumber' => 100,
                'skillPaletteFlag' => 1,
                ...$this->audit(1, 'システム管理者'),
            ]);

            $headLayerId = DB::table('layer')->insertGetId([
                'name' => '本部', 'highLayerId' => null, 'companyId' => $companyId,
                ...$this->audit(1, 'システム管理者'),
            ]);
            $departmentLayerId = DB::table('layer')->insertGetId([
                'name' => '部署', 'highLayerId' => $headLayerId, 'companyId' => $companyId,
                ...$this->audit(1, 'システム管理者'),
            ]);

            $headOfficeId = DB::table('organization')->insertGetId([
                'name' => '本社', 'displayOrder' => 1, 'highOrganizationId' => null,
                'companyId' => $companyId, 'layerId' => $headLayerId,
                ...$this->audit(1, 'システム管理者'),
            ]);
            $developmentId = DB::table('organization')->insertGetId([
                'name' => '開発部', 'displayOrder' => 1, 'highOrganizationId' => $headOfficeId,
                'companyId' => $companyId, 'layerId' => $departmentLayerId,
                ...$this->audit(1, 'システム管理者'),
            ]);
            $salesId = DB::table('organization')->insertGetId([
                'name' => '営業部', 'displayOrder' => 2, 'highOrganizationId' => $headOfficeId,
                'companyId' => $companyId, 'layerId' => $departmentLayerId,
                ...$this->audit(1, 'システム管理者'),
            ]);

            $systemAdminId = $this->user($companyId, $headOfficeId, 0, 'システム管理者', 'system-admin@example.test', 1);
            $organizationAdminId = $this->user($companyId, $developmentId, 1, '組織管理者', 'org-admin@example.test', 1);
            $generalUserId = $this->user($companyId, $salesId, 2, '一般ユーザー', 'user@example.test', 0);

            $developmentGroupId = DB::table('group')->insertGetId([
                'name' => '開発チーム', 'displayOrder' => 1, 'companyId' => $companyId,
                ...$this->audit($systemAdminId, 'システム管理者'),
            ]);
            $salesGroupId = DB::table('group')->insertGetId([
                'name' => '営業チーム', 'displayOrder' => 2, 'companyId' => $companyId,
                ...$this->audit($systemAdminId, 'システム管理者'),
            ]);

            foreach ([[$organizationAdminId, $developmentGroupId], [$generalUserId, $salesGroupId]] as [$userId, $groupId]) {
                DB::table('userGroup')->insert([
                    'userId' => $userId, 'groupId' => $groupId,
                    ...$this->audit($systemAdminId, 'システム管理者'),
                ]);
                DB::table('defaultPublicGroup')->insert([
                    'userId' => $userId, 'groupId' => $groupId,
                    ...$this->audit($systemAdminId, 'システム管理者'),
                ]);
            }

            $movieOneId = $this->movie($companyId, $generalUserId, '営業研修：基本編', '顧客対応の基本を学ぶ研修動画です。', 0, 0, 0, null, '一般ユーザー');
            $movieTwoId = $this->movie($companyId, $organizationAdminId, 'Laravel API設計', 'API設計とテストの社内勉強会です。', 1, 0, 1, 1, '組織管理者');
            $movieThreeId = $this->movie($companyId, $systemAdminId, '全社セキュリティ研修', '全社員向けの共通研修です。', 0, 1, 1, 2, 'システム管理者');

            $companyLinkId = DB::table('movieCompany')->insertGetId([
                'movieId' => $movieTwoId, 'companyId' => $companyId,
                ...$this->audit($systemAdminId, 'システム管理者'),
            ]);
            $groupLinkId = DB::table('movieGroup')->insertGetId([
                'movieId' => $movieOneId, 'groupId' => $salesGroupId,
                ...$this->audit($systemAdminId, 'システム管理者'),
            ]);
            DB::table('movieUser')->insert([
                ['movieId' => $movieOneId, 'userId' => $generalUserId, 'movieCompanyId' => null, 'movieGroupId' => $groupLinkId, ...$this->audit($systemAdminId, 'システム管理者')],
                ['movieId' => $movieTwoId, 'userId' => $generalUserId, 'movieCompanyId' => $companyLinkId, 'movieGroupId' => null, ...$this->audit($systemAdminId, 'システム管理者')],
            ]);
            DB::table('movieGood')->insert([
                'movieId' => $movieOneId,
                ...$this->audit($organizationAdminId, '組織管理者'),
            ]);
            DB::table('movieComment')->insert([
                'movieId' => $movieOneId, 'comment' => 'わかりやすい内容でした。',
                ...$this->audit($organizationAdminId, '組織管理者'),
            ]);
            DB::table('movieViewHistory')->insert([
                'movieId' => $movieOneId,
                ...$this->audit($organizationAdminId, '組織管理者'),
            ]);
            DB::table('relatedMovie')->insert([
                'movieId' => $movieOneId, 'relatedMovieId' => $movieTwoId,
                ...$this->audit($systemAdminId, 'システム管理者'),
            ]);
            DB::table('tag')->insert([
                'name' => '研修', 'displayOrder' => 1, 'companyId' => $companyId,
                ...$this->audit($systemAdminId, 'システム管理者'),
            ]);

            unset($movieThreeId, $developmentGroupId);
        });
    }

    private function user(int $companyId, int $organizationId, int $authority, string $name, string $email, int $adminFlag): int
    {
        return DB::table('user')->insertGetId([
            'authority' => $authority,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('DemoPass123!'),
            'salt' => 'DEMO123456',
            'status' => 0,
            'imagePath' => null,
            'organizationId' => $organizationId,
            'companyId' => $companyId,
            'lastLoginAt' => null,
            'passwordUpdatedAt' => now('UTC'),
            'adminFlag' => $adminFlag,
            'mailDeliveryPermit' => 1,
            ...$this->audit(1, 'システム管理者'),
        ]);
    }

    private function movie(int $companyId, int $creatorId, string $title, string $description, int $recommend, int $common, int $public, ?int $order, string $creatorName): int
    {
        return DB::table('movie')->insertGetId([
            'title' => $title,
            'description' => $description,
            'type' => 0,
            'status' => 0,
            'convertingStatus' => 1,
            'encodeRetryCount' => 0,
            'preMovieUploadId' => null,
            'preMoviePath' => null,
            'moviePath' => null,
            'thumbnailPath' => null,
            'recommend' => $recommend,
            'recommendDisplayOrder' => $order,
            'publicFlag' => $public,
            'isDownloadable' => 0,
            'documentPath' => null,
            'documentOnlyFlag' => 0,
            'companyId' => $companyId,
            'ratingTargetUserId' => null,
            'officialDisplayOrder' => null,
            'commonMovieFlag' => $common,
            ...$this->audit($creatorId, $creatorName),
        ]);
    }

    /** @return array{createdAt: \DateTimeInterface, createdBy: int, createdUserName: string, updatedAt: \DateTimeInterface, updatedBy: int, updatedUserName: string} */
    private function audit(int $actorId, string $actorName): array
    {
        $now = now('UTC');

        return [
            'createdAt' => $now,
            'createdBy' => $actorId,
            'createdUserName' => $actorName,
            'updatedAt' => $now,
            'updatedBy' => $actorId,
            'updatedUserName' => $actorName,
        ];
    }
}
