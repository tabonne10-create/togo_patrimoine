<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DomainesController;
use App\Http\Controllers\InventaireController;
use App\Http\Controllers\MouvementsController;
use App\Http\Controllers\PatrimoineController;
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

    // Domaines métier couverts par la plateforme
    Route::get('/domaines', [DomainesController::class, 'index'])->name('domaines.index');

    // Espace administrateur (permissions vérifiées dans le contrôleur)
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::get('/admin/utilisateurs', [AdminController::class, 'users'])->name('admin.users');
    Route::get('/admin/roles', [AdminController::class, 'roles'])->name('admin.roles');
    Route::get('/admin/audit', [AdminController::class, 'audit'])->name('admin.audit');
});
