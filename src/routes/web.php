<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/users');
Route::view('/login', 'auth.login')->name('login');
Route::view('/users', 'users.index')->name('users.index');
Route::view('/users/add', 'users.form')->name('users.create');
Route::get('/users/{id}/edit', fn (int $id) => view('users.form', ['userId' => $id]))->whereNumber('id')->name('users.edit');
Route::get('/users/{id}', fn (int $id) => view('users.show', ['userId' => $id]))->whereNumber('id')->name('users.show');
