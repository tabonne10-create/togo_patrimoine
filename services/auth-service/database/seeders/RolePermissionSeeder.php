<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Attribue les permissions aux rôles selon la matrice des besoins.
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * Correspondance rôle => permissions.
     */
    private const MATRIX = [
        Role::ADMIN => '*', // toutes les permissions

        Role::COMPTABLE => [
            'users.view',
            'roles.view',
            'assets.view',
            'inventory.view', 'inventory.manage', 'inventory.validate',
            'movements.view', 'movements.validate',
            'documents.view',
            'notifications.view', 'alerts.view',
            'reports.view', 'reports.export', 'dashboard.view',
        ],

        Role::GESTIONNAIRE => [
            'users.view',
            'assets.view', 'assets.create', 'assets.update',
            'inventory.view',
            'movements.view', 'movements.create',
            'documents.view', 'documents.manage',
            'notifications.view',
            'reports.view', 'dashboard.view',
        ],

        Role::AGENT => [
            'assets.view',
            'inventory.view', 'inventory.scan',
            'notifications.view',
        ],

        Role::REGIONAL => [
            'assets.view',
            'inventory.view',
            'movements.view',
            'notifications.view', 'alerts.view',
            'reports.view', 'dashboard.view',
        ],

        Role::AUDITEUR => [
            'users.view',
            'roles.view',
            'audit.view',
            'assets.view',
            'inventory.view',
            'movements.view',
            'documents.view',
            'reports.view', 'dashboard.view',
        ],

        Role::DECIDEUR => [
            'assets.view',
            'inventory.view',
            'movements.view',
            'notifications.view', 'alerts.view',
            'reports.view', 'reports.export', 'dashboard.view',
        ],
    ];

    public function run(): void
    {
        foreach (self::MATRIX as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->first();
            if (! $role) {
                continue;
            }

            if ($permissionNames === '*') {
                $permissionIds = Permission::pluck('id')->all();
            } else {
                $permissionIds = Permission::whereIn('name', $permissionNames)->pluck('id')->all();
            }

            $role->permissions()->sync($permissionIds);
        }
    }
}
