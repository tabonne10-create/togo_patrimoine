<?php

use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\LocationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TogoPatrim — patrimoine-service API
| Préfixe : /api  (ex: http://localhost:8002/api/assets)
| Toutes les routes exigent un token Sanctum valide (vérifié
| auprès de l'auth-service) + la permission correspondante.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth.service'])->group(function () {

    // ---------- BIENS (assets) ----------
    Route::get('/assets', [AssetController::class, 'index'])
        ->middleware('permission:assets.view');

    Route::post('/assets', [AssetController::class, 'store'])
        ->middleware('permission:assets.create');

    Route::get('/assets/lookup/{code}', [AssetController::class, 'lookup'])
        ->where('code', '.*')
        ->middleware('permission:assets.view')
        ->name('assets.lookup');

    Route::get('/assets/{asset}/qrcode', [AssetController::class, 'qrcode'])
        ->middleware('permission:assets.view');

    Route::get('/assets/{asset}', [AssetController::class, 'show'])
        ->middleware('permission:assets.view');

    Route::put('/assets/{asset}', [AssetController::class, 'update'])
        ->middleware('permission:assets.update');

    Route::patch('/assets/{asset}', [AssetController::class, 'update'])
        ->middleware('permission:assets.update');

    Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])
        ->middleware('permission:assets.delete');

    // Affectation / transfert / position GPS
    Route::post('/assets/{asset}/assign', [AssetController::class, 'assign'])
        ->middleware('permission:assets.update,movements.create');

    Route::post('/assets/{asset}/transfer', [AssetController::class, 'transfer'])
        ->middleware('permission:assets.update,movements.create');

    Route::patch('/assets/{asset}/position', [AssetController::class, 'updatePosition'])
        ->middleware('permission:assets.update,inventory.scan');

    // Documents / photos
    Route::post('/assets/{asset}/documents', [AssetController::class, 'storeDocument'])
        ->middleware('permission:assets.update,documents.manage');

    Route::delete('/assets/{asset}/documents/{document}', [AssetController::class, 'destroyDocument'])
        ->middleware('permission:assets.update,documents.manage');

    // ---------- CATÉGORIES ----------
    Route::apiResource('categories', CategoryController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middlewareFor('index', 'permission:assets.view')
        ->middlewareFor('store', 'permission:assets.create')
        ->middlewareFor('update', 'permission:assets.create')
        ->middlewareFor('destroy', 'permission:assets.delete');

    // ---------- LOCALISATIONS & RÉGIONS ----------
    Route::get('/regions', [LocationController::class, 'regions'])
        ->middleware('permission:assets.view');

    Route::apiResource('locations', LocationController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy'])
        ->middlewareFor('index', 'permission:assets.view')
        ->middlewareFor('show', 'permission:assets.view')
        ->middlewareFor('store', 'permission:assets.create')
        ->middlewareFor('update', 'permission:assets.create')
        ->middlewareFor('destroy', 'permission:assets.delete');

    // ---------- ALERTES PATRIMONIALES ----------
    Route::get('/alerts', [AlertController::class, 'index'])
        ->middleware('permission:assets.view,alerts.view');

    Route::get('/alerts/stats', [AlertController::class, 'stats'])
        ->middleware('permission:assets.view,alerts.view,dashboard.view');

    Route::post('/alerts/scan', [AlertController::class, 'scan'])
        ->middleware('permission:assets.update,assets.create,movements.validate');

    Route::post('/alerts/{alert}/resolve', [AlertController::class, 'resolve'])
        ->middleware('permission:assets.update,assets.create,movements.validate');
});
