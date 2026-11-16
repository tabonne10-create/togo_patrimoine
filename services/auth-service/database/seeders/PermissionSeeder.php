<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Permissions du auth-service + permissions des autres microservices
     * (utilisées pour les vérifications inter-services via les rôles).
     */
    public function run(): void
    {
        $permissions = [
            // --- Utilisateurs ---
            ['name' => 'users.view', 'label' => 'Voir les utilisateurs'],
            ['name' => 'users.create', 'label' => 'Créer un utilisateur'],
            ['name' => 'users.update', 'label' => 'Modifier un utilisateur'],
            ['name' => 'users.delete', 'label' => 'Supprimer / désactiver un utilisateur'],

            // --- Rôles ---
            ['name' => 'roles.view', 'label' => 'Voir les rôles'],
            ['name' => 'roles.manage', 'label' => 'Gérer les rôles et permissions'],

            // --- Permissions ---
            ['name' => 'permissions.view', 'label' => 'Voir les permissions'],
            ['name' => 'permissions.manage', 'label' => 'Gérer les permissions'],

            // --- Audit ---
            ['name' => 'audit.view', 'label' => 'Consulter le journal d\'audit'],

            // --- Patrimoine (patrimoine-service) ---
            ['name' => 'assets.view', 'label' => 'Consulter les biens'],
            ['name' => 'assets.create', 'label' => 'Créer un bien'],
            ['name' => 'assets.update', 'label' => 'Modifier un bien'],
            ['name' => 'assets.delete', 'label' => 'Supprimer un bien'],

            // --- Inventaire (inventaire-service) ---
            ['name' => 'inventory.view', 'label' => 'Consulter les inventaires'],
            ['name' => 'inventory.manage', 'label' => 'Gérer les campagnes d\'inventaire'],
            ['name' => 'inventory.scan', 'label' => 'Scanner les QR codes (terrain)'],
            ['name' => 'inventory.validate', 'label' => 'Valider les inventaires'],

            // --- Mouvements (mouvements-service) ---
            ['name' => 'movements.view', 'label' => 'Consulter les mouvements'],
            ['name' => 'movements.create', 'label' => 'Créer un mouvement'],
            ['name' => 'movements.validate', 'label' => 'Valider les mouvements'],

            // --- Documents (documents-service) ---
            ['name' => 'documents.view', 'label' => 'Consulter les documents'],
            ['name' => 'documents.manage', 'label' => 'Gérer les documents'],

            // --- Notifications (notifications-service) ---
            ['name' => 'notifications.view', 'label' => 'Consulter les notifications'],
            ['name' => 'alerts.view', 'label' => 'Consulter les alertes patrimoniales'],

            // --- Reporting (reporting-service) ---
            ['name' => 'reports.view', 'label' => 'Consulter les rapports'],
            ['name' => 'reports.export', 'label' => 'Exporter les rapports (PDF/Excel)'],
            ['name' => 'dashboard.view', 'label' => 'Consulter le tableau de bord'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['name' => $permission['name']], $permission);
        }
    }
}
