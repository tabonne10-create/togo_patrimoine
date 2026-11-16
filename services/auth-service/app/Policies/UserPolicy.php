<?php

namespace App\Policies;

use App\Models\User;

/**
 * Règles d'accès sur les utilisateurs.
 * Appelées via $this->authorize() ou Gate::authorize dans les contrôleurs,
 * ou via le middleware 'can' sur les routes.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('users.view');
    }

    public function view(User $user, User $model): bool
    {
        // Un utilisateur peut voir son propre profil ; sinon permission users.view
        return $user->id === $model->id || $user->hasPermission('users.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('users.create');
    }

    public function update(User $user, User $model): bool
    {
        // Un utilisateur peut modifier son propre profil ; sinon permission users.update
        return $user->id === $model->id || $user->hasPermission('users.update');
    }

    public function delete(User $user, User $model): bool
    {
        // Interdit de se supprimer soi-même ; sinon permission users.delete
        return $user->id !== $model->id && $user->hasPermission('users.delete');
    }
}
