<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Comptes de démonstration pour les tests et la soutenance.
 *
 * Mot de passe par défaut : voir README du service.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = env('SEED_USER_PASSWORD', 'TogoPatrim2026!');

        $users = [
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'email' => 'admin@togopatrim.tg',
                'phone' => '+228 90 00 00 01',
                'region' => 'maritime',
                'roles' => [Role::ADMIN],
            ],
            [
                'first_name' => 'Afi',
                'last_name' => 'Comptable',
                'email' => 'comptable@togopatrim.tg',
                'phone' => '+228 90 00 00 02',
                'region' => 'maritime',
                'roles' => [Role::COMPTABLE],
            ],
            [
                'first_name' => 'Kossi',
                'last_name' => 'Gestionnaire',
                'email' => 'gestionnaire@togopatrim.tg',
                'phone' => '+228 90 00 00 03',
                'region' => 'plateaux',
                'roles' => [Role::GESTIONNAIRE],
            ],
            [
                'first_name' => 'Ama',
                'last_name' => 'AgentTerrain',
                'email' => 'agent@togopatrim.tg',
                'phone' => '+228 90 00 00 04',
                'region' => 'centrale',
                'roles' => [Role::AGENT],
            ],
            [
                'first_name' => 'Yao',
                'last_name' => 'RegionalKara',
                'email' => 'regional@togopatrim.tg',
                'phone' => '+228 90 00 00 05',
                'region' => 'kara',
                'roles' => [Role::REGIONAL],
            ],
            [
                'first_name' => 'Solange',
                'last_name' => 'Auditrice',
                'email' => 'auditeur@togopatrim.tg',
                'phone' => '+228 90 00 00 06',
                'region' => 'savanes',
                'roles' => [Role::AUDITEUR],
            ],
            [
                'first_name' => 'Koffi',
                'last_name' => 'Decideur',
                'email' => 'decideur@togopatrim.tg',
                'phone' => '+228 90 00 00 07',
                'region' => 'maritime',
                'roles' => [Role::DECIDEUR],
            ],
        ];

        foreach ($users as $data) {
            $roleNames = $data['roles'];
            unset($data['roles']);

            $user = User::updateOrCreate(
                ['email' => $data['email']],
                array_merge($data, [
                    'password' => Hash::make($defaultPassword),
                    'is_active' => true,
                ])
            );

            // Attribue les rôles
            $roleIds = Role::whereIn('name', $roleNames)->pluck('id');
            $user->roles()->sync(
                $roleIds->mapWithKeys(fn ($id) => [
                    $id => ['assigned_by' => null, 'assigned_at' => now()],
                ])->all()
            );
        }
    }
}
