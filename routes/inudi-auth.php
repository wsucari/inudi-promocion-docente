<?php

use App\Http\Controllers\Inudi\AuthController;
use App\Http\Controllers\Inudi\UserController;
use App\Http\Middleware\InudiActiveAccount;
use App\Http\Middleware\InudiAdmin;
use App\Http\Middleware\InudiPasswordChanged;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\InudiSecurityHeaders;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));
Route::middleware([InudiSecurityHeaders::class,'guest'])->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('inudi.login.submit');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware([InudiSecurityHeaders::class,'auth', InudiActiveAccount::class])->group(function () {
    Route::get('/mi-cuenta/contrasena', [AuthController::class, 'editPassword'])->name('inudi.password.edit');
    Route::post('/mi-cuenta/contrasena', [AuthController::class, 'updatePassword'])->middleware('throttle:6,1')->name('inudi.password.update');

    Route::middleware(InudiPasswordChanged::class)->group(function () {
        Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
        Route::prefix('admin')->middleware(InudiAdmin::class)->name('inudi.')->group(function () {
            Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
            Route::get('/usuarios/crear', [UserController::class, 'create'])->name('users.create');
            Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
            Route::get('/usuarios/{user}/editar', [UserController::class, 'edit'])->name('users.edit');
            Route::patch('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
            Route::patch('/usuarios/{user}/estado', [UserController::class, 'status'])->name('users.status');
            Route::patch('/usuarios/{user}/contrasena', [UserController::class, 'resetPassword'])->name('users.reset');
        });
    });
});
