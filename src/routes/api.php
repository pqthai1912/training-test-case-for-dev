<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\MovieController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/refreshToken', [AuthController::class, 'refresh']);

    Route::middleware('jwt')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/user/organization', [UserController::class, 'withOrganization']);
        Route::get('/user', [UserController::class, 'index']);
        Route::post('/user', [UserController::class, 'store']);
        Route::get('/user/{id}', [UserController::class, 'show'])->whereNumber('id');
        Route::put('/user/{id}', [UserController::class, 'update'])->whereNumber('id');
        Route::delete('/user/{id}', [UserController::class, 'destroy'])->whereNumber('id');

        Route::get('/organization', [OrganizationController::class, 'index']);
        Route::get('/group', [GroupController::class, 'index']);

        Route::patch('/movie/recommend/{id}', [MovieController::class, 'recommend'])->whereNumber('id');
        Route::post('/movie/good/{movieId}', [MovieController::class, 'like'])->whereNumber('movieId');
        Route::delete('/movie/good/{movieId}', [MovieController::class, 'unlike'])->whereNumber('movieId');
        Route::delete('/movie/{id}', [MovieController::class, 'destroy'])->whereNumber('id');
    });
});
