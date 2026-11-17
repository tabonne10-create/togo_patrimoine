<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espace administrateur : pilotage, utilisateurs, rôles et audit.
 * Lecture seule pour l'instant — chaque page exige la permission
 * correspondante (vérifiée côté serveur à chaque requête).
 */
class AdminController extends Controller
{
    /** Tableau de bord admin : volumes réels, aucune donnée inventée. */
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request, 'users.view');

        return view('admin.index', [
            'stats' => [
                'utilisateurs' => User::count(),
                'actifs' => User::where('is_active', true)->count(),
                'roles' => Role::count(),
                'permissions' => \App\Models\Permission::count(),
                'actions_audit' => AuditLog::count(),
            ],
            'derniersAudits' => AuditLog::with('user')->latest()->limit(10)->get(),
        ]);
    }

    /** Liste des utilisateurs (lecture seule). */
    public function users(Request $request): View
    {
        $this->authorizeAdmin($request, 'users.view');

        $users = User::with('roles')->orderBy('last_name')->paginate(20);

        return view('admin.users', ['users' => $users]);
    }

    /** Rôles et permissions (lecture seule). */
    public function roles(Request $request): View
    {
        $this->authorizeAdmin($request, 'roles.view');

        $roles = Role::with('permissions')->orderBy('name')->get();

        return view('admin.roles', ['roles' => $roles]);
    }

    /** Journal d'audit (lecture seule). */
    public function audit(Request $request): View
    {
        $this->authorizeAdmin($request, 'audit.view');

        $logs = AuditLog::with('user')->latest()->paginate(30);

        return view('admin.audit', ['logs' => $logs]);
    }

    /**
     * Garde d'accès : l'utilisateur doit être actif et détenir
     * la permission demandée. 403 explicite sinon.
     */
    private function authorizeAdmin(Request $request, string $permission): void
    {
        $user = $request->user();
        abort_unless($user && $user->is_active !== false && $user->hasPermission($permission), 403);
    }
}
