<?php

use App\Http\Controllers\Api\DocumentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API documents-service
|
| Gestion centralisée des documents du patrimoine (photos, factures,
| contrats, PV, garanties…). Toutes les routes exigent un token Bearer
| vérifié auprès de l'auth-service.
|
| Permissions : documents.view (lecture), documents.manage (écriture).
|--------------------------------------------------------------------------
*/

Route::middleware(['service.token'])->group(function () {

    Route::get('/documents/stats', [DocumentController::class, 'stats'])
        ->middleware('permission:documents.view');

    Route::get('/documents', [DocumentController::class, 'index'])
        ->middleware('permission:documents.view');

    Route::post('/documents', [DocumentController::class, 'store'])
        ->middleware('permission:documents.manage');

    Route::get('/documents/asset/{assetUuid}', [DocumentController::class, 'forAsset'])
        ->middleware('permission:documents.view');

    Route::get('/documents/{document}', [DocumentController::class, 'show'])
        ->middleware('permission:documents.view');

    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
        ->middleware('permission:documents.view');

    Route::get('/documents/{document}/accesses', [DocumentController::class, 'accesses'])
        ->middleware('permission:documents.view');

    Route::put('/documents/{document}', [DocumentController::class, 'update'])
        ->middleware('permission:documents.manage');

    Route::patch('/documents/{document}', [DocumentController::class, 'update'])
        ->middleware('permission:documents.manage');

    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])
        ->middleware('permission:documents.manage');
});
