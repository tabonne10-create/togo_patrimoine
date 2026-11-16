<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePermissionRequest;
use App\Models\Permission;
use App\Services\AuditLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    use AuthorizesRequests;

    /**
     * Liste toutes les permissions (regroupables par préfixe : users.*, roles.*, etc.).
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Permission::class);

        $permissions = Permission::query()
            ->when($request->search, fn ($q, $s) => $q->where('name', 'ilike', "%{$s}%")->orWhere('label', 'ilike', "%{$s}%"))
            ->orderBy('name')
            ->get()
            ->groupBy(fn ($p) => explode('.', $p->name)[0])
            ->map(fn ($group) => $group->values());

        return response()->json(['permissions' => $permissions]);
    }

    public function store(StorePermissionRequest $request): JsonResponse
    {
        $this->authorize('create', Permission::class);

        $permission = Permission::create($request->validated());

        AuditLogger::log('permission.created', $request->user(), 'Permission', $permission->id, null, $permission->only(['name', 'label']), $request);

        return response()->json([
            'message' => 'Permission créée avec succès.',
            'permission' => $permission,
        ], 201);
    }

    public function destroy(Request $request, Permission $permission): JsonResponse
    {
        $this->authorize('delete', $permission);

        $permission->roles()->detach();
        $permission->delete();

        AuditLogger::log('permission.deleted', $request->user(), 'Permission', $permission->id, ['name' => $permission->name], null, $request);

        return response()->json(['message' => 'Permission supprimée avec succès.']);
    }
}
