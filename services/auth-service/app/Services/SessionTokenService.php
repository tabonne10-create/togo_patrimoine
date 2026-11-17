<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Token Sanctum lié à la session web courante.
 *
 * - Un seul token par session, restreint aux lectures patrimoine.
 * - Le jeton en clair n'est jamais stocké en base ni exposé :
 *   il est conservé chiffré dans la session serveur.
 * - Expiration explicite via expires_at (Sanctum) + TTL session.
 * - Révocation ciblée : seul le token de la session est supprimé.
 */
class SessionTokenService
{
    private const SESSION_KEY = 'patrimoine_session_token';

    /**
     * Retourne le token en clair pour la session, en le créant si besoin.
     */
    public function tokenFor(User $user, Request $request): ?string
    {
        if (! $user->is_active) {
            return null;
        }

        $stored = $request->session()->get(self::SESSION_KEY);

        if ($stored && ! empty($stored['token']) && ! empty($stored['expires_at'])
            && now()->lt(\Illuminate\Support\Carbon::parse($stored['expires_at']))) {
            try {
                return Crypt::decryptString($stored['token']);
            } catch (\Throwable) {
                // Jeton illisible : on en réémet un nouveau ci-dessous.
            }
        }

        $expiresAt = now()->addMinutes((int) config('services.patrimoine.token_ttl', 480));
        $accessToken = $user->createToken(
            'session-web-patrimoine',
            ['patrimoine:read'],
            $expiresAt
        );

        $request->session()->put(self::SESSION_KEY, [
            'id' => $accessToken->accessToken->id,
            'token' => Crypt::encryptString($accessToken->plainTextToken),
            'expires_at' => $expiresAt->toIso8601String(),
        ]);

        return $accessToken->plainTextToken;
    }

    /**
     * Révoque uniquement le token de la session courante.
     */
    public function revoke(Request $request): void
    {
        $stored = $request->session()->pull(self::SESSION_KEY);

        if (! $stored || empty($stored['id'])) {
            return;
        }

        $request->user()?->tokens()->whereKey($stored['id'])->delete();
    }

    /**
     * Invalide le jeton stocké (ex. : rejet 401 par le service métier)
     * sans le révoquer côté base — il expirera de lui-même.
     */
    public function forget(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }
}
