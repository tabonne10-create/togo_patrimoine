<?php

use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\MovementController;
use App\Http\Controllers\Api\RepairController;
use App\Http\Controllers\Api\WriteOffController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API TogoPatrim — mouvements-service (port 8004)
|--------------------------------------------------------------------------
| Toutes les routes exigent un token Sanctum vérifié auprès de
| l'auth-service (middleware auth.service).
|
| Permissions : movements.view / movements.create / movements.validate
| (gérées par l'auth-service, rôle agent_inventaire inclus pour la
| consultation via la policy).
*/

Route::middleware(['auth.service'])->group(function () {

    // --- Mouvements : consultation (policy autorise agent_inventaire) ---
    Route::get('/movements', [MovementController::class, 'index']);
    Route::get('/movements/{movement}', [MovementController::class, 'show']);
    Route::get('/assets/{assetUuid}/movements', [MovementController::class, 'forAsset']);
    Route::get('/movements-types', fn () => \App\Models\MovementType::where('is_active', true)->get(['id', 'code', 'label']));

    // --- Mouvements : création (movements.create) ---
    Route::post('/assignments', [AssignmentController::class, 'store'])
        ->middleware('permission:movements.create');
    Route::post('/transfers', [AssignmentController::class, 'storeTransfer'])
        ->middleware('permission:movements.create');
    Route::post('/repairs', [RepairController::class, 'store'])
        ->middleware('permission:movements.create');
    Route::post('/repairs/{repair}/complete', [RepairController::class, 'complete'])
        ->middleware('permission:movements.create,movements.validate');
    Route::post('/write-offs', [WriteOffController::class, 'store'])
        ->middleware('permission:movements.create');

    // --- Mouvements : validation / rejet / confirmation ---
    Route::post('/movements/{movement}/validate', [MovementController::class, 'validate'])
        ->middleware('permission:movements.validate');
    Route::post('/movements/{movement}/reject', [MovementController::class, 'reject'])
        ->middleware('permission:movements.validate');
    Route::post('/movements/{movement}/confirm', [MovementController::class, 'confirm'])
        ->middleware('permission:movements.create,movements.validate');

    // --- Réparations : consultation ---
    Route::get('/repairs', [RepairController::class, 'index']);

    // --- Alertes patrimoniales ---
    Route::get('/alerts', [AlertController::class, 'index']);
    Route::get('/alerts/stats', [AlertController::class, 'stats']);
    Route::post('/alerts/scan', [AlertController::class, 'scan'])
        ->middleware('permission:movements.create,movements.validate');
    Route::post('/alerts/{alert}/resolve', [AlertController::class, 'resolve'])
        ->middleware('permission:movements.create,movements.validate');
});
