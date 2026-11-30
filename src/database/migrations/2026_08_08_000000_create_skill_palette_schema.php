<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->unsignedInteger('userNumber');
            $table->unsignedTinyInteger('skillPaletteFlag')->default(0);
            $this->audit($table);
        });

        Schema::create('layer', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 10);
            $table->foreignId('highLayerId')->nullable()->constrained('layer')->nullOnDelete();
            $table->foreignId('companyId')->constrained('company')->cascadeOnDelete();
            $table->unique(['companyId', 'name']);
            $this->audit($table);
        });

        Schema::create('organization', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 20);
            $table->unsignedInteger('displayOrder')->default(1);
            $table->foreignId('highOrganizationId')->nullable()->constrained('organization')->nullOnDelete();
            $table->foreignId('companyId')->constrained('company')->cascadeOnDelete();
            $table->foreignId('layerId')->constrained('layer')->restrictOnDelete();
            $table->index(['companyId', 'displayOrder']);
            $this->audit($table);
        });

        Schema::create('user', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('authority');
            $table->string('name', 20);
            $table->string('email', 50)->unique();
            $table->string('password', 255);
            $table->string('salt', 10);
            $table->unsignedTinyInteger('status')->default(0);
            $table->string('imagePath', 100)->nullable();
            $table->foreignId('organizationId')->constrained('organization')->restrictOnDelete();
            $table->foreignId('companyId')->constrained('company')->restrictOnDelete();
            $table->dateTime('lastLoginAt')->nullable();
            $table->dateTime('passwordUpdatedAt')->nullable();
            $table->unsignedTinyInteger('adminFlag')->default(0);
            $table->unsignedTinyInteger('mailDeliveryPermit')->default(1);
            $table->index(['companyId', 'status', 'authority']);
            $this->audit($table);
        });

        Schema::create('refreshToken', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('userId')->constrained('user')->cascadeOnDelete();
            $table->string('refreshToken', 50)->unique();
            $this->audit($table);
        });

        Schema::create('group', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 20);
            $table->unsignedInteger('displayOrder')->default(1);
            $table->foreignId('companyId')->constrained('company')->cascadeOnDelete();
            $table->unique(['companyId', 'name']);
            $table->unique(['companyId', 'displayOrder']);
            $this->audit($table);
        });

        Schema::create('userGroup', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('userId')->constrained('user')->cascadeOnDelete();
            $table->foreignId('groupId')->constrained('group')->cascadeOnDelete();
            $table->unique(['userId', 'groupId']);
            $this->audit($table);
        });

        Schema::create('defaultPublicGroup', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('userId')->constrained('user')->cascadeOnDelete();
            $table->foreignId('groupId')->constrained('group')->cascadeOnDelete();
            $table->unique(['userId', 'groupId']);
            $this->audit($table);
        });

        Schema::create('tag', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 20);
            $table->unsignedInteger('displayOrder')->default(1);
            $table->foreignId('companyId')->constrained('company')->cascadeOnDelete();
            $table->unique(['companyId', 'name']);
            $table->unique(['companyId', 'displayOrder']);
            $this->audit($table);
        });

        Schema::create('movie', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 50)->default('無題の動画');
            $table->string('description', 500)->nullable();
            $table->unsignedTinyInteger('type')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
            $table->unsignedTinyInteger('convertingStatus')->default(0);
            $table->unsignedInteger('encodeRetryCount')->default(0);
            $table->string('preMovieUploadId', 1000)->nullable();
            $table->string('preMoviePath', 100)->nullable();
            $table->string('moviePath', 100)->nullable();
            $table->string('thumbnailPath', 100)->nullable();
            $table->unsignedTinyInteger('recommend')->default(0);
            $table->unsignedInteger('recommendDisplayOrder')->nullable();
            $table->unsignedTinyInteger('publicFlag')->default(0);
            $table->unsignedTinyInteger('isDownloadable')->default(0);
            $table->string('documentPath', 100)->nullable();
            $table->unsignedTinyInteger('documentOnlyFlag')->default(0);
            $table->foreignId('companyId')->constrained('company')->cascadeOnDelete();
            $table->unsignedTinyInteger('ratingTargetUserId')->nullable();
            $table->unsignedInteger('officialDisplayOrder')->nullable();
            $table->unsignedTinyInteger('commonMovieFlag')->default(0);
            $table->index(['companyId', 'status', 'recommend']);
            $this->audit($table);
        });

        Schema::create('movieCompany', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movieId')->constrained('movie')->cascadeOnDelete();
            $table->foreignId('companyId')->constrained('company')->cascadeOnDelete();
            $table->unique(['companyId', 'movieId']);
            $this->audit($table);
        });

        Schema::create('movieGroup', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movieId')->constrained('movie')->cascadeOnDelete();
            $table->foreignId('groupId')->constrained('group')->cascadeOnDelete();
            $table->unique(['groupId', 'movieId']);
            $this->audit($table);
        });

        Schema::create('movieUser', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movieId')->constrained('movie')->cascadeOnDelete();
            $table->foreignId('userId')->constrained('user')->cascadeOnDelete();
            $table->foreignId('movieCompanyId')->nullable()->constrained('movieCompany')->cascadeOnDelete();
            $table->foreignId('movieGroupId')->nullable()->constrained('movieGroup')->cascadeOnDelete();
            $table->index(['userId', 'movieId']);
            $this->audit($table);
        });

        Schema::create('relatedMovie', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movieId')->constrained('movie')->cascadeOnDelete();
            $table->foreignId('relatedMovieId')->constrained('movie')->cascadeOnDelete();
            $table->unique(['movieId', 'relatedMovieId']);
            $this->audit($table);
        });

        Schema::create('movieTag', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movieId')->constrained('movie')->cascadeOnDelete();
            $table->foreignId('tagId')->constrained('tag')->cascadeOnDelete();
            $table->unique(['movieId', 'tagId']);
            $this->audit($table);
        });

        Schema::create('movieRating', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movieId')->unique()->constrained('movie')->cascadeOnDelete();
            $table->unsignedInteger('implementationYear');
            $table->unsignedInteger('implementationMonth');
            $table->unsignedInteger('implementationTimes');
            foreach (range(1, 15) as $index) {
                $table->decimal("score{$index}", 3, 2);
            }
            $table->decimal('average', 3, 2);
            $table->unsignedTinyInteger('class');
            $table->decimal('principalComponent2nd', 3, 2);
            $table->decimal('principalComponent3rd', 3, 2);
            foreach (['skillLevel', 'skillType', 'learningThemeTitle1', 'learningTheme1', 'objective1', 'learningThemeTitle2', 'learningTheme2', 'objective2', 'learningThemeTitle3', 'learningTheme3', 'objective3', 'learningThemeTitleRunnerUp', 'learningThemeRunnerUp', 'objectiveRunnerUp'] as $column) {
                $table->text($column);
            }
            foreach (range(1, 15) as $index) {
                $table->decimal("companyAverage{$index}", 3, 2);
                $table->decimal("companyTopScore{$index}", 3, 2);
            }
            $this->audit($table);
        });

        Schema::create('movieGood', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movieId')->constrained('movie')->cascadeOnDelete();
            $table->unique(['movieId', 'createdBy']);
            $this->audit($table);
        });

        Schema::create('movieComment', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movieId')->constrained('movie')->cascadeOnDelete();
            $table->string('comment', 500);
            $this->audit($table);
        });

        Schema::create('movieViewHistory', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movieId')->constrained('movie')->cascadeOnDelete();
            $table->index(['movieId', 'createdBy']);
            $this->audit($table);
        });
    }

    public function down(): void
    {
        foreach (['movieViewHistory', 'movieComment', 'movieGood', 'movieRating', 'movieTag', 'relatedMovie', 'movieUser', 'movieGroup', 'movieCompany', 'movie', 'tag', 'defaultPublicGroup', 'userGroup', 'group', 'refreshToken', 'user', 'organization', 'layer', 'company'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function audit(Blueprint $table): void
    {
        $table->dateTime('createdAt')->useCurrent();
        $table->unsignedBigInteger('createdBy')->index();
        $table->string('createdUserName', 20);
        $table->dateTime('updatedAt')->useCurrent();
        $table->unsignedBigInteger('updatedBy')->index();
        $table->string('updatedUserName', 20);
    }
};
