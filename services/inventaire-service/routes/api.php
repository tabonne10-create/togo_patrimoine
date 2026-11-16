<?php

use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\DiscrepancyController;
use App\Http\Controllers\Api\ScanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API inventaire-service
|
| Toutes les routes exigent un token Bearer Sanctum vérifié auprès de
| l'auth-service (VerifyServiceToken) + la permission correspondante.
|
| Permissions : inventory.view, inventory.manage, inventory.scan,
| inventory.validate (définies dans auth-service).
|--------------------------------------------------------------------------
*/

Route::middleware(['service.token'])->group(function () {

    /* ---------------- Campagnes d'inventaire ---------------- */

    Route::get('/campaigns', [CampaignController::class, 'index'])
        ->middleware('permission:inventory.view');

    Route::post('/campaigns', [CampaignController::class, 'store'])
        ->middleware('permission:inventory.manage');

    Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])
        ->middleware('permission:inventory.view');

    Route::put('/campaigns/{campaign}', [CampaignController::class, 'update'])
        ->middleware('permission:inventory.manage');

    Route::patch('/campaigns/{campaign}', [CampaignController::class, 'update'])
        ->middleware('permission:inventory.manage');

    Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy'])
        ->middleware('permission:inventory.manage');

    // Biens de la campagne
    Route::get('/campaigns/{campaign}/items', [CampaignController::class, 'items'])
        ->middleware('permission:inventory.view');

    Route::post('/campaigns/{campaign}/items', [CampaignController::class, 'storeItem'])
        ->middleware('permission:inventory.manage');

    Route::delete('/campaigns/{campaign}/items/{item}', [CampaignController::class, 'destroyItem'])
        ->middleware('permission:inventory.manage');

    // Cycle de vie
    Route::post('/campaigns/{campaign}/start', [CampaignController::class, 'start'])
        ->middleware('permission:inventory.manage');

    Route::post('/campaigns/{campaign}/close', [CampaignController::class, 'close'])
        ->middleware('permission:inventory.manage');

    Route::post('/campaigns/{campaign}/validate', [CampaignController::class, 'validateCampaign'])
        ->middleware('permission:inventory.validate');

    /* ---------------- Scans (terrain + hors ligne) ---------------- */

    Route::post('/scans', [ScanController::class, 'store'])
        ->middleware('permission:inventory.scan');

    Route::post('/scans/sync', [ScanController::class, 'sync'])
        ->middleware('permission:inventory.scan');

    Route::get('/scans', [ScanController::class, 'index'])
        ->middleware('permission:inventory.view');

    Route::get('/scans/{scan}', [ScanController::class, 'show'])
        ->middleware('permission:inventory.view');

    /* ---------------- Écarts ---------------- */

    Route::get('/discrepancies', [DiscrepancyController::class, 'index'])
        ->middleware('permission:inventory.view');

    Route::get('/discrepancies/stats', [DiscrepancyController::class, 'stats'])
        ->middleware('permission:inventory.view');

    Route::post('/discrepancies', [DiscrepancyController::class, 'store'])
        ->middleware('permission:inventory.scan,inventory.manage');

    Route::get('/discrepancies/{discrepancy}', [DiscrepancyController::class, 'show'])
        ->middleware('permission:inventory.view');

    Route::patch('/discrepancies/{discrepancy}/status', [DiscrepancyController::class, 'updateStatus'])
        ->middleware('permission:inventory.view');
});
