<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\SessionTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Affiche le formulaire de connexion (invités uniquement).
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Authentifie l'utilisateur via la session web (guard "web").
     * Applique les mêmes règles que la connexion API : compte actif requis.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => ['Les identifiants sont incorrects.'],
            ]);
        }

        $user = Auth::user();

        // Même contrôle que AuthController::login (API) : compte désactivé refusé.
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => ['Ce compte est désactivé. Contactez l\'administrateur.'],
            ]);
        }

        // Anti fixation de session + journal d'audit (sans mot de passe).
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);
        AuditLogger::log('auth.login_web', $user, 'User', $user->id, null, null, $request);

        return redirect()->intended('/dashboard');
    }

    /**
     * Déconnexion web : invalide la session courante et régénère le jeton CSRF.
     * Ne touche pas aux tokens Sanctum (API) de l'utilisateur.
     */
    public function logout(Request $request, SessionTokenService $tokens): RedirectResponse
    {
        // Révoque uniquement le token Sanctum de cette session web
        // (les tokens API de l'utilisateur ne sont pas touchés).
        $tokens->revoke($request);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
