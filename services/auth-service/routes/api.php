<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TogoPatrim — auth-service API
| Préfixe : /api  (ex: http://localhost:8001/api/auth/login)
|--------------------------------------------------------------------------
*/

// ---------- Routes publiques ----------
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('auth.forgot');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('auth.reset');
});

// ---------- Routes protégées (token Sanctum requis) ----------
Route::middleware('auth:sanctum')->group(function () {

    // --- Authentification / session ---
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    // --- Utilisateurs ---
    Route::apiResource('users', UserController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy'])
        ->middlewareFor('index', 'permission:users.view')
        ->middlewareFor('store', 'permission:users.create')
        ->middlewareFor('show', 'permission:users.view')
        ->middlewareFor('update', 'permission:users.update')
        ->middlewareFor('destroy', 'permission:users.delete');

    Route::post('/users/{user}/roles/{role}', [UserController::class, 'assignRole'])
        ->middleware('permission:users.update')
        ->name('users.roles.assign');

    Route::delete('/users/{user}/roles/{role}', [UserController::class, 'removeRole'])
        ->middleware('permission:users.update')
        ->name('users.roles.remove');

    // --- Rôles ---
    Route::apiResource('roles', RoleController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy'])
        ->middlewareFor('index', 'permission:roles.view')
        ->middlewareFor('show', 'permission:roles.view')
        ->middlewareFor('store', 'permission:roles.manage')
        ->middlewareFor('update', 'permission:roles.manage')
        ->middlewareFor('destroy', 'permission:roles.manage');

    Route::put('/roles/{role}/permissions', [RoleController::class, 'syncPermissions'])
        ->middleware('permission:roles.manage')
        ->name('roles.permissions.sync');

    // --- Permissions ---
    Route::get('/permissions', [PermissionController::class, 'index'])
        ->middleware('permission:permissions.view')
        ->name('permissions.index');

    Route::post('/permissions', [PermissionController::class, 'store'])
        ->middleware('permission:permissions.manage')
        ->name('permissions.store');

    Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])
        ->middleware('permission:permissions.manage')
        ->name('permissions.destroy');
});
