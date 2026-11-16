<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Les 7 rôles TogoPatrim.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => Role::ADMIN,
                'label' => 'Administrateur',
                'description' => 'Gère les utilisateurs, services, rôles et paramètres.',
            ],
            [
                'name' => Role::COMPTABLE,
                'label' => 'Comptable des matières',
                'description' => 'Valide les entrées, sorties, transferts et inventaires.',
            ],
            [
                'name' => Role::GESTIONNAIRE,
                'label' => 'Gestionnaire patrimonial',
                'description' => 'Enregistre et met à jour les biens.',
            ],
            [
                'name' => Role::AGENT,
                'label' => 'Agent d\'inventaire',
                'description' => 'Scanne les QR codes et vérifie les biens sur le terrain.',
            ],
            [
                'name' => Role::REGIONAL,
                'label' => 'Responsable régional',
                'description' => 'Consulte les biens de sa région.',
            ],
            [
                'name' => Role::AUDITEUR,
                'label' => 'Auditeur',
                'description' => 'Consulte les données sans les modifier.',
            ],
            [
                'name' => Role::DECIDEUR,
                'label' => 'Décideur',
                'description' => 'Consulte les tableaux de bord et rapports.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
