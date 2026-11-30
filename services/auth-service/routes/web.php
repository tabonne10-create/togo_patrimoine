<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CarteController;
use App\Http\Controllers\DocumentsController;
use App\Http\Controllers\DomainesController;
use App\Http\Controllers\ExportsController;
use App\Http\Controllers\InventaireController;
use App\Http\Controllers\MouvementsController;
use App\Http\Controllers\NotificationController;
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
    })->middleware('permission:dashboard.view')->name('dashboard');

    // Consultation patrimoine + écritures contrôlées (permissions dans les contrôleurs)
    Route::get('/patrimoine', [PatrimoineController::class, 'index'])->name('patrimoine.index');
    Route::get('/patrimoine/creer', [PatrimoineController::class, 'create'])->name('patrimoine.create');
    Route::post('/patrimoine', [PatrimoineController::class, 'store'])
        ->middleware('throttle:30,1')->name('patrimoine.store');
    Route::get('/patrimoine/{asset}/modifier', [PatrimoineController::class, 'edit'])->name('patrimoine.edit');
    Route::match(['put', 'patch'], '/patrimoine/{asset}', [PatrimoineController::class, 'update'])
        ->middleware('throttle:30,1')->name('patrimoine.update');
    Route::get('/patrimoine/{asset}', [PatrimoineController::class, 'show'])->name('patrimoine.show');

    // Consultation mouvements + écritures contrôlées
    Route::get('/mouvements', [MouvementsController::class, 'index'])->name('mouvements.index');
    Route::get('/mouvements/creer', [MouvementsController::class, 'create'])->name('mouvements.create');
    Route::post('/mouvements', [MouvementsController::class, 'store'])
        ->middleware('throttle:30,1')->name('mouvements.store');
    Route::post('/mouvements/{movement}/valider', [MouvementsController::class, 'validate'])
        ->middleware('throttle:30,1')->name('mouvements.validate');
    Route::post('/mouvements/{movement}/rejeter', [MouvementsController::class, 'reject'])
        ->middleware('throttle:30,1')->name('mouvements.reject');
    Route::get('/mouvements/{movement}', [MouvementsController::class, 'show'])->name('mouvements.show');

    // Consultation inventaires + écritures contrôlées
    Route::get('/inventaires', [InventaireController::class, 'index'])->name('inventaire.index');
    Route::get('/inventaires/creer', [InventaireController::class, 'create'])->name('inventaire.create');
    Route::post('/inventaires', [InventaireController::class, 'store'])
        ->middleware('throttle:30,1')->name('inventaire.store');
    Route::post('/inventaires/{campaign}/items', [InventaireController::class, 'storeItem'])
        ->middleware('throttle:30,1')->name('inventaire.items.store');
    Route::post('/inventaires/{campaign}/demarrer', [InventaireController::class, 'start'])
        ->middleware('throttle:30,1')->name('inventaire.start');
    Route::post('/inventaires/{campaign}/cloturer', [InventaireController::class, 'close'])
        ->middleware('throttle:30,1')->name('inventaire.close');
    Route::post('/inventaires/{campaign}/valider', [InventaireController::class, 'validate'])
        ->middleware('throttle:30,1')->name('inventaire.validate');
    Route::get('/inventaires/{campaign}', [InventaireController::class, 'show'])->name('inventaire.show');

    // Notifications internes (permission notifications.view)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/lu', [NotificationController::class, 'markRead'])
        ->middleware('throttle:60,1')->name('notifications.read');
    Route::post('/notifications/tout-lu', [NotificationController::class, 'markAllRead'])
        ->middleware('throttle:30,1')->name('notifications.readAll');

    // Carte nationale opérationnelle (lecture seule, données réelles)
    Route::get('/carte', [CarteController::class, 'index'])->name('carte.index');

    // Documents : téléchargement proxyfié + association à un bien (upload)
    Route::get('/documents/{document}/telecharger', [DocumentsController::class, 'download'])
        ->name('documents.download');
    Route::post('/documents', [DocumentsController::class, 'store'])
        ->middleware('throttle:30,1')->name('documents.store');

    // Rapports agrégés (données réelles, permission reports.view)
    Route::get('/rapports', [RapportsController::class, 'index'])->name('rapports.index');

    // Exports à la volée (permission reports.export, audit report.exported)
    Route::get('/exports/biens', [ExportsController::class, 'biens'])
        ->middleware('throttle:10,1')->name('exports.biens');
    Route::get('/exports/mouvements', [ExportsController::class, 'mouvements'])
        ->middleware('throttle:10,1')->name('exports.mouvements');
    Route::get('/exports/campagnes', [ExportsController::class, 'campagnes'])
        ->middleware('throttle:10,1')->name('exports.campagnes');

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
    Route::post('/scan/sync', [ScanController::class, 'sync'])
        ->middleware('throttle:30,1')->name('scan.sync');

    // Espace administrateur (permissions vérifiées dans le contrôleur)
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::get('/admin/utilisateurs', [AdminController::class, 'users'])->name('admin.users');
    Route::get('/admin/utilisateurs/creer', [AdminController::class, 'createUser'])->name('admin.users.create');
    Route::post('/admin/utilisateurs', [AdminController::class, 'storeUser'])
        ->middleware('throttle:30,1')->name('admin.users.store');
    Route::post('/admin/utilisateurs/{user}/statut', [AdminController::class, 'toggleStatus'])
        ->name('admin.users.status');
    Route::post('/admin/utilisateurs/{user}/role', [AdminController::class, 'updateRole'])
        ->name('admin.users.role');
    Route::get('/admin/roles', [AdminController::class, 'roles'])->name('admin.roles');
    Route::get('/admin/audit', [AdminController::class, 'audit'])->name('admin.audit');
});
