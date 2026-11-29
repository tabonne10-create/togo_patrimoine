<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Espace administrateur : pilotage, utilisateurs, rôles et audit.
 * Les écritures (statut, rôle, création) exigent la permission
 * correspondante et sont journalisées dans l'audit.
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
        $roles = Role::orderBy('name')->get();

        return view('admin.users', ['users' => $users, 'roles' => $roles]);
    }

    /** Formulaire de création d'un utilisateur. */
    public function createUser(Request $request): View
    {
        $this->authorizeAdmin($request, 'users.create');

        return view('admin.user-create', [
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    /** Crée un utilisateur avec un rôle et un mot de passe initial. */
    public function storeUser(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request, 'users.create');

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::exists('roles', 'name')],
        ]);

        $role = Role::where('name', $data['role'])->firstOrFail();

        $user = User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);
        $user->roles()->sync([$role->id => [
            'assigned_by' => $request->user()->id,
            'assigned_at' => now(),
        ]]);

        AuditLogger::log('admin.user_created', $request->user(), 'User', $user->id,
            null, ['email' => $user->email, 'role' => $role->name], $request);

        return redirect()->route('admin.users')
            ->with('succes', "Utilisateur {$user->email} créé avec le rôle {$role->label}.");
    }

    /** Active ou désactive un compte (auto-désactivation interdite). */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request, 'users.update');

        abort_if($user->id === $request->user()->id, 422, 'Vous ne pouvez pas modifier votre propre compte.');

        $user->update(['is_active' => ! $user->is_active]);

        AuditLogger::log('admin.user_status', $request->user(), 'User', $user->id,
            null, ['is_active' => $user->is_active, 'email' => $user->email], $request);

        return back()->with('succes',
            $user->is_active ? "Compte de {$user->email} activé." : "Compte de {$user->email} désactivé.");
    }

    /** Remplace le rôle d'un utilisateur (auto-modification interdite). */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request, 'users.update');

        abort_if($user->id === $request->user()->id, 422, 'Vous ne pouvez pas modifier votre propre rôle.');

        $data = $request->validate([
            'role' => ['required', Rule::exists('roles', 'name')],
        ]);

        $role = Role::where('name', $data['role'])->firstOrFail();
        $ancien = $user->roles->pluck('name')->implode(', ');

        $user->roles()->sync([$role->id => [
            'assigned_by' => $request->user()->id,
            'assigned_at' => now(),
        ]]);

        AuditLogger::log('admin.user_role', $request->user(), 'User', $user->id,
            ['roles' => $ancien], ['roles' => $role->name], $request);

        return back()->with('succes',
            "Rôle de {$user->email} : {$ancien} → {$role->label}.");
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
