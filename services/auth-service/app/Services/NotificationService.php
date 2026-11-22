<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Notifications internes — fan-out à l'écriture.
 *
 * Règle : permission = groupe, user_id = personne.
 * - notify()   : résout les destinataires actifs détenant l'une des
 *                permissions données, déduplique, insère en une
 *                seule requête groupée.
 * - notifyUser(): notification ciblée (auteur d'un mouvement,
 *                responsable d'un bien…).
 *
 * Déduplication : une notification non lue avec le même
 * (user_id, dedupe_key) dans les 10 dernières minutes est ignorée.
 * Le lien doit être un chemin interne (« /… » sans « // » nulle part) ;
 * toute valeur externe est rejetée (null + warning).
 *
 * notify() ne bloque jamais le flux métier : toute erreur est
 * journalisée (Log::error) et la méthode retourne 0.
 */
class NotificationService
{
    /** Fenêtre de déduplication en minutes. */
    private const DEDUPE_WINDOW_MINUTES = 10;

    /**
     * Notifie tous les utilisateurs actifs détenant au moins une des
     * permissions données (sauf $exclude).
     *
     * @return int nombre de notifications réellement insérées
     */
    public function notify(
        array $permissions,
        string $type,
        string $title,
        ?string $body = null,
        ?string $link = null,
        ?User $exclude = null
    ): int {
        try {
            $permissions = array_values(array_filter(array_map('strval', $permissions)));
            $title = trim($title);
            $link = $this->sanitizeLink($link);

            if ($permissions === [] || $title === '') {
                Log::warning('NotificationService::notify appelée avec paramètres vides', [
                    'type' => $type,
                ]);

                return 0;
            }

            // Permission inexistante dans le référentiel : avertissement.
            $known = Permission::whereIn('name', $permissions)->pluck('name')->all();
            $unknown = array_diff($permissions, $known);
            if ($unknown !== []) {
                Log::warning('NotificationService : permission(s) inconnue(s)', [
                    'permissions' => $unknown,
                ]);
            }
            if ($known === []) {
                Log::warning('NotificationService : aucune permission valide, aucun destinataire', [
                    'type' => $type,
                    'permissions' => $permissions,
                ]);

                return 0;
            }

            // Destinataires : utilisateurs actifs dont un rôle porte
            // au moins une des permissions. distinct() déduplique les
            // utilisateurs multi-rôles / multi-permissions.
            $recipientIds = User::query()
                ->where('is_active', true)
                ->whereHas('roles.permissions', function ($q) use ($known) {
                    $q->whereIn('permissions.name', $known);
                })
                ->when($exclude, fn ($q) => $q->whereKeyNot($exclude->id))
                ->pluck('users.id')
                ->unique()
                ->all();

            if ($recipientIds === []) {
                Log::warning('NotificationService : aucun destinataire actif pour la permission', [
                    'type' => $type,
                    'permissions' => $known,
                ]);

                return 0;
            }

            $dedupeKey = $this->dedupeKey($type, $link);
            $recipientIds = $this->filterDuplicates($recipientIds, $dedupeKey);

            if ($recipientIds === []) {
                return 0;
            }

            $now = now();
            $rows = array_map(fn ($userId) => [
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'link' => $link,
                'dedupe_key' => $dedupeKey,
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ], $recipientIds);

            // Insertion groupée : une seule requête pour tous les destinataires.
            DB::table('notifications')->insert($rows);

            return count($rows);
        } catch (\Throwable $e) {
            Log::error('NotificationService::notify a échoué', [
                'type' => $type,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Notification ciblée sur un utilisateur précis (auteur d'un
     * mouvement, responsable d'un bien…). Déduplique comme notify().
     */
    public function notifyUser(
        User $recipient,
        string $type,
        string $title,
        ?string $body = null,
        ?string $link = null
    ): void {
        try {
            $title = trim($title);
            $link = $this->sanitizeLink($link);

            if ($title === '' || ! $recipient->is_active) {
                return;
            }

            $dedupeKey = $this->dedupeKey($type, $link);

            $isDuplicate = Notification::where('user_id', $recipient->id)
                ->where('type', $type)
                ->where('dedupe_key', $dedupeKey)
                ->whereNull('read_at')
                ->where('created_at', '>=', Carbon::now()->subMinutes(self::DEDUPE_WINDOW_MINUTES))
                ->exists();

            if ($isDuplicate) {
                return;
            }

            Notification::create([
                'user_id' => $recipient->id,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'link' => $link,
                'dedupe_key' => $dedupeKey,
            ]);
        } catch (\Throwable $e) {
            Log::error('NotificationService::notifyUser a échoué', [
                'type' => $type,
                'user_id' => $recipient->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Lien interne uniquement : commence par « / » et ne contient
     * aucun « // » (protocole, hôte, chemin ambigu). Sinon rejeté.
     */
    private function sanitizeLink(?string $link): ?string
    {
        if ($link === null) {
            return null;
        }

        $link = trim($link);

        // « // » capte protocole/hôte ; « \ » est ambigu (les navigateurs
        // le traitent comme « / », ce qui recréerait « //hote »).
        if ($link === '' || ! str_starts_with($link, '/') || str_contains($link, '//') || str_contains($link, '\\')) {
            Log::warning('NotificationService : lien rejeté (externe ou ambigu)', ['link' => $link]);

            return null;
        }

        return $link;
    }

    private function dedupeKey(string $type, ?string $link): string
    {
        return sha1($type.'|'.($link ?? ''));
    }

    /**
     * Retire les destinataires ayant déjà une notification non lue
     * identique (même type + lien) dans la fenêtre de déduplication.
     * La dédup ne porte que sur les notifications NON lues : une
     * notification déjà consultée n'empêche pas une nouvelle alerte.
     */
    private function filterDuplicates(array $recipientIds, string $dedupeKey): array
    {
        $windowStart = Carbon::now()->subMinutes(self::DEDUPE_WINDOW_MINUTES);

        $alreadyNotified = Notification::whereIn('user_id', $recipientIds)
            ->where('dedupe_key', $dedupeKey)
            ->whereNull('read_at')
            ->where('created_at', '>=', $windowStart)
            ->pluck('user_id')
            ->all();

        return array_values(array_diff($recipientIds, $alreadyNotified));
    }
}
