<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    use AuthorizesRequests;

    /**
     * Liste des rôles avec leurs permissions.
     */
    public function index(): JsonResponse
    {
        $roles = Role::with('permissions:id,name,label')->get();

        return response()->json(['roles' => $roles]);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $this->authorize('create', Role::class);

        $data = $request->validated();
        $permissionIds = $data['permissions'] ?? [];
        unset($data['permissions']);

        $role = Role::create($data);
        $role->permissions()->sync($permissionIds);

        AuditLogger::log('role.created', $request->user(), 'Role', $role->id, null, $role->only(['name', 'label']), $request);

        return response()->json([
            'message' => 'Rôle créé avec succès.',
            'role' => $role->load('permissions:id,name,label'),
        ], 201);
    }

    public function show(Role $role): JsonResponse
    {
        $this->authorize('view', $role);

        return response()->json([
            'role' => $role->load('permissions:id,name,label', 'users:id,first_name,last_name,email'),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $this->authorize('update', $role);

        $oldValues = $role->only(['name', 'label', 'description']);
        $oldPermissions = $role->permissions->pluck('id')->all();

        $data = $request->validated();
        $permissionIds = $data['permissions'] ?? null;
        unset($data['permissions']);

        $role->update($data);

        if ($permissionIds !== null) {
            $role->permissions()->sync($permissionIds);
        }

        AuditLogger::log(
            'role.updated', $request->user(), 'Role', $role->id,
            ['role' => $oldValues, 'permissions' => $oldPermissions],
            ['role' => $role->fresh()->only(array_keys($oldValues)), 'permissions' => $permissionIds],
            $request
        );

        return response()->json([
            'message' => 'Rôle mis à jour avec succès.',
            'role' => $role->fresh()->load('permissions:id,name,label'),
        ]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        $this->authorize('delete', $role);

        $role->permissions()->detach();
        $role->users()->detach();
        $role->delete();

        AuditLogger::log('role.deleted', $request->user(), 'Role', $role->id, ['name' => $role->name], null, $request);

        return response()->json(['message' => 'Rôle supprimé avec succès.']);
    }

    /**
     * Synchronise les permissions d'un rôle (remplace tout l'ensemble).
     */
    public function syncPermissions(Request $request, Role $role): JsonResponse
    {
        $this->authorize('update', $role);

        $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $oldPermissions = $role->permissions->pluck('id')->all();
        $role->permissions()->sync($request->input('permissions'));

        AuditLogger::log(
            'role.permissions_synced', $request->user(), 'Role', $role->id,
            ['permissions' => $oldPermissions],
            ['permissions' => $request->input('permissions')],
            $request
        );

        return response()->json([
            'message' => 'Permissions du rôle mises à jour.',
            'role' => $role->fresh()->load('permissions:id,name,label'),
        ]);
    }
}
