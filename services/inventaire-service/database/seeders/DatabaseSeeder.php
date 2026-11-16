<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * inventaire-service n'a pas de données de référence à semer :
 * les campagnes sont créées via l'API par les utilisateurs
 * (comptable_matieres / admin — permission inventory.manage).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Aucune donnée de référence : le service démarre vide.
    }
}
