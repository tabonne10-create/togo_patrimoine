<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use AuthorizesRequests;

    /**
     * Liste paginée des utilisateurs (avec leurs rôles).
     */
    public function index(Request $request): JsonResponse
    {
        $users = User::with('roles:id,name,label')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'ilike', "%{$search}%")
                      ->orWhere('last_name', 'ilike', "%{$search}%")
                      ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->when($request->region, fn ($q) => $q->where('region', $request->region))
            ->when($request->has('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('last_name')
            ->paginate($request->integer('per_page', 15));

        return response()->json($users);
    }

    /**
     * Crée un nouvel utilisateur et lui attribue éventuellement des rôles.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();
        $roleIds = $data['roles'] ?? [];
        unset($data['roles']);

        $user = User::create($data);

        if (! empty($roleIds)) {
            $roles = Role::whereIn('id', $roleIds)->get();
            foreach ($roles as $role) {
                $user->assignRole($role, $request->user()->id);
            }
        }

        AuditLogger::log('user.created', $request->user(), 'User', $user->id, null, $user->only(['first_name', 'last_name', 'email']), $request);

        return response()->json([
            'message' => 'Utilisateur créé avec succès.',
            'user' => $user->load('roles:id,name,label'),
        ], 201);
    }

    /**
     * Affiche un utilisateur.
     */
    public function show(Request $request, User $user): JsonResponse
    {
        $this->authorize('view', $user);

        return response()->json([
            'user' => $user->load('roles:id,name,label', 'roles.permissions:id,name,label'),
        ]);
    }

    /**
     * Met à jour un utilisateur (profil et/ou rôles).
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);

        $oldValues = $user->only(['first_name', 'last_name', 'email', 'phone', 'region', 'is_active']);
        $oldRoleIds = $user->roles->pluck('id')->all();

        $data = $request->validated();
        $roleIds = $data['roles'] ?? null;
        unset($data['roles']);

        // Ne jamais laisser un admin se désactiver lui-même
        if ($user->id === $request->user()->id && isset($data['is_active']) && ! $data['is_active']) {
            return response()->json(['message' => 'Vous ne pouvez pas désactiver votre propre compte.'], 422);
        }

        if (! empty($data['password'])) {
            // Le cast 'hashed' gère le hachage automatiquement
        } else {
            unset($data['password']);
        }

        $user->update($data);

        if ($roleIds !== null) {
            $user->roles()->sync(
                collect($roleIds)->mapWithKeys(fn ($roleId) => [
                    $roleId => ['assigned_by' => $request->user()->id, 'assigned_at' => now()],
                ])->all()
            );
        }

        AuditLogger::log(
            'user.updated', $request->user(), 'User', $user->id,
            ['user' => $oldValues, 'roles' => $oldRoleIds],
            ['user' => $user->fresh()->only(array_keys($oldValues)), 'roles' => $roleIds],
            $request
        );

        return response()->json([
            'message' => 'Utilisateur mis à jour avec succès.',
            'user' => $user->fresh()->load('roles:id,name,label'),
        ]);
    }

    /**
     * Désactive un utilisateur (soft delete logique via is_active=false).
     * Ses tokens Sanctum sont révoqués immédiatement.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Vous ne pouvez pas supprimer votre propre compte.'], 422);
        }

        $user->update(['is_active' => false]);
        $user->tokens()->delete(); // déconnecte l'utilisateur partout

        AuditLogger::log('user.deactivated', $request->user(), 'User', $user->id, ['is_active' => true], ['is_active' => false], $request);

        return response()->json(['message' => 'Utilisateur désactivé avec succès.']);
    }

    /**
     * Attribue un rôle à un utilisateur.
     */
    public function assignRole(Request $request, User $user, Role $role): JsonResponse
    {
        $this->authorize('update', $user);

        $user->assignRole($role, $request->user()->id);

        AuditLogger::log('role.assigned', $request->user(), 'User', $user->id, null, ['role' => $role->name], $request);

        return response()->json(['message' => "Rôle « {$role->label} » attribué à {$user->first_name} {$user->last_name}."]);
    }

    /**
     * Retire un rôle à un utilisateur.
     */
    public function removeRole(Request $request, User $user, Role $role): JsonResponse
    {
        $this->authorize('update', $user);

        $user->removeRole($role);

        AuditLogger::log('role.removed', $request->user(), 'User', $user->id, ['role' => $role->name], null, $request);

        return response()->json(['message' => "Rôle « {$role->label} » retiré de {$user->first_name} {$user->last_name}."]);
    }
}
