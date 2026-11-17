<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PatrimoineController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/credits', function () {
    return view('credits');
})->name('credits');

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
});
