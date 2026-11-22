<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Journal d'audit centralisé du auth-service.
 *
 * Enregistre qui a fait quoi, quand, depuis quelle IP.
 * Les autres microservices auront leur propre audit ou appelleront ce service.
 */
class AuditLogger
{
    /**
     * Enregistre une action sensible dans audit_logs.
     *
     * @param  string  $action  ex: auth.login, user.created, role.assigned
     * @param  User|null  $user  utilisateur à l'origine de l'action (null = système/anonyme)
     * @param  string|null  $entityType  type d'entité (User, Role, Permission...)
     * @param  string|null  $entityId  uuid de l'entité concernée
     * @param  array|null  $oldValues  valeurs avant modification
     * @param  array|null  $newValues  valeurs après modification
     * @param  Request|null  $request  requête HTTP (pour IP et user-agent)
     */
    public static function log(
        string $action,
        ?User $user = null,
        ?string $entityType = null,
        ?string $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Request $request = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues !== null ? self::sanitize($oldValues) : null,
            'new_values' => $newValues !== null ? self::sanitize($newValues) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    /**
     * Rend les valeurs stockables en JSON : les chaînes en encodage
     * invalide (ex. saisie client non UTF-8) sont assainies au lieu de
     * faire échouer l'insertion d'audit — l'audit ne doit jamais
     * transformer une erreur métier en erreur 500.
     */
    private static function sanitize(mixed $value): mixed
    {
        if (is_string($value)) {
            $clean = json_decode((string) json_encode($value, JSON_INVALID_UTF8_SUBSTITUTE), true);

            return is_string($clean) ? $clean : '';
        }

        if (is_array($value)) {
            return array_map(self::sanitize(...), $value);
        }

        return $value;
    }
}
