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
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }
}
