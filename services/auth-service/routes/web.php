<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CarteController;
use App\Http\Controllers\DocumentsController;
use App\Http\Controllers\DomainesController;
use App\Http\Controllers\InventaireController;
use App\Http\Controllers\MouvementsController;
use App\Http\Controllers\PatrimoineController;
use App\Http\Controllers\RapportsController;
use App\Http\Controllers\ScanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/credits', function () {
    return view('credits');
})->name('credits');

Route::get('/securite', function () {
    return view('securite');
})->name('securite');

// --- Authentification web (session Laravel) ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Consultation patrimoine (lecture seule, via patrimoine-service)
    Route::get('/patrimoine', [PatrimoineController::class, 'index'])->name('patrimoine.index');
    Route::get('/patrimoine/{asset}', [PatrimoineController::class, 'show'])->name('patrimoine.show');

    // Consultation mouvements (lecture seule, via mouvements-service)
    Route::get('/mouvements', [MouvementsController::class, 'index'])->name('mouvements.index');
    Route::get('/mouvements/{movement}', [MouvementsController::class, 'show'])->name('mouvements.show');

    // Consultation inventaires (lecture seule, via inventaire-service)
    Route::get('/inventaires', [InventaireController::class, 'index'])->name('inventaire.index');
    Route::get('/inventaires/{campaign}', [InventaireController::class, 'show'])->name('inventaire.show');

    // Carte nationale opérationnelle (lecture seule, données réelles)
    Route::get('/carte', [CarteController::class, 'index'])->name('carte.index');

    // Documents : téléchargement proxyfié (lecture seule, permissions du service)
    Route::get('/documents/{document}/telecharger', [DocumentsController::class, 'download'])
        ->name('documents.download');

    // Rapports agrégés (données réelles, permission reports.view)
    Route::get('/rapports', [RapportsController::class, 'index'])->name('rapports.index');

    // Domaines métier couverts par la plateforme
    Route::get('/domaines', [DomainesController::class, 'index'])->name('domaines.index');

    // Scanner de biens (mobile-first, lecture + relevé + écart)
    Route::get('/scan', [ScanController::class, 'index'])->name('scan.index');
    Route::post('/scan/verifier', [ScanController::class, 'verify'])
        ->middleware('throttle:30,1')->name('scan.verify');
    Route::post('/scan/releve', [ScanController::class, 'releve'])
        ->middleware('throttle:30,1')->name('scan.releve');
    Route::post('/scan/anomalie', [ScanController::class, 'anomalie'])
        ->middleware('throttle:30,1')->name('scan.anomalie');

    // Espace administrateur (permissions vérifiées dans le contrôleur)
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::get('/admin/utilisateurs', [AdminController::class, 'users'])->name('admin.users');
    Route::get('/admin/roles', [AdminController::class, 'roles'])->name('admin.roles');
    Route::get('/admin/audit', [AdminController::class, 'audit'])->name('admin.audit');
});
