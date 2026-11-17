<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuse l'accès aux pages protégées si le compte a été désactivé
 * après l'ouverture de la session : déconnecte et renvoie au login.
 */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // fresh() : is_active peut avoir changé depuis l'ouverture de session.
        if ($user && ! $user->fresh()?->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Ce compte est désactivé. Contactez l\'administrateur.']);
        }

        return $next($request);
    }
}
