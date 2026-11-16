<?php

namespace App\Policies;

use App\Models\Movement;
use App\Models\ServiceUser;

/**
 * Authorization des mouvements.
 *
 * - Consultation : permission movements.view, ou rôle agent_inventaire
 *   (l'agent doit pouvoir suivre les biens lors des inventaires même si
 *   la matrile auth ne lui donne pas movements.view).
 * - Création : permission movements.create.
 * - Validation / rejet : permission movements.validate.
 * - Confirmation d'arrivée : movements.create ou movements.validate.
 */
class MovementPolicy
{
    public function viewAny(ServiceUser $user): bool
    {
        return $user->hasPermission('movements.view')
            || $user->hasRole('agent_inventaire');
    }

    public function view(ServiceUser $user, Movement $movement): bool
    {
        return $this->viewAny($user);
    }

    public function create(ServiceUser $user): bool
    {
        return $user->hasPermission('movements.create');
    }

    public function validateMovement(ServiceUser $user): bool
    {
        return $user->hasPermission('movements.validate');
    }

    public function confirm(ServiceUser $user): bool
    {
        return $user->hasPermission('movements.create')
            || $user->hasPermission('movements.validate');
    }

    public function delete(ServiceUser $user, Movement $movement): bool
    {
        // La suppression n'est pas exposée : les mouvements sont conservés
        // pour la traçabilité. Réservé à l'administrateur par sécurité.
        return $user->hasRole('admin');
    }
}
