<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Connexion : vérifie les identifiants et retourne un token Sanctum.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            AuditLogger::log('auth.login_failed', $user, 'User', $user?->id, null, null, $request);
            throw ValidationException::withMessages([
                'email' => ['Les identifiants sont incorrects.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Ce compte est désactivé. Contactez l\'administrateur.',
            ], 403);
        }

        $user->load('roles.permissions');
        $user->update(['last_login_at' => now()]);

        $token = $user->createToken($request->input('device_name', 'api'))->plainTextToken;

        AuditLogger::log('auth.login', $user, 'User', $user->id, null, null, $request);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userPayload($user),
        ]);
    }

    /**
     * Déconnexion : révoque le token courant.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        AuditLogger::log('auth.logout', $request->user(), 'User', $request->user()->id, null, null, $request);

        return response()->json(['message' => 'Déconnecté avec succès.']);
    }

    /**
     * Profil de l'utilisateur connecté (rôles + permissions).
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('roles.permissions');

        return response()->json(['user' => $this->userPayload($user)]);
    }

    /**
     * Réinitialisation du token d'accès (utile pour les apps mobiles/PWA).
     */
    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();

        $token = $user->createToken('refresh')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Demande de réinitialisation de mot de passe.
     * Envoie un email avec un lien/token (configuré via MAIL_MAILER, 'log' en dev).
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            AuditLogger::log('auth.password_reset_requested', null, 'User', null, null, ['email' => $request->email], $request);

            return response()->json(['message' => 'Si cet email existe, un lien de réinitialisation a été envoyé.']);
        }

        return response()->json(['message' => 'Impossible d\'envoyer le lien pour le moment.'], 429);
    }

    /**
     * Réinitialisation effective du mot de passe.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => null,
                ])->save();

                // Révoque tous les tokens existants après changement de mot de passe
                $user->tokens()->delete();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            AuditLogger::log('auth.password_reset', null, 'User', null, null, ['email' => $request->email], $request);

            return response()->json(['message' => 'Mot de passe réinitialisé avec succès.']);
        }

        return response()->json(['message' => 'Le token est invalide ou expiré.'], 422);
    }

    /**
     * Charge utile utilisateur normalisée pour les réponses API.
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'region' => $user->region,
            'is_active' => $user->is_active,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'roles' => $user->roles->map(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => $role->label,
            ]),
            'permissions' => $user->roles
                ->flatMap(fn ($role) => $role->permissions)
                ->unique('id')
                ->map(fn ($permission) => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'label' => $permission->label,
                ])
                ->values(),
        ];
    }
}
