<?php

namespace Database\Seeders;

use App\Models\MovementType;
use Illuminate\Database\Seeder;

class MovementTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'affectation', 'label' => 'Affectation', 'description' => 'Affectation d\'un bien à un service.', 'requires_validation' => true],
            ['code' => 'transfert', 'label' => 'Transfert', 'description' => 'Transfert d\'un bien entre deux services.', 'requires_validation' => true],
            ['code' => 'panne', 'label' => 'Déclaration de panne', 'description' => 'Déclaration d\'une panne sur un bien.', 'requires_validation' => true],
            ['code' => 'reparation', 'label' => 'Réparation', 'description' => 'Mise en réparation d\'un bien.', 'requires_validation' => true],
            ['code' => 'retour_reparation', 'label' => 'Retour après réparation', 'description' => 'Retour du bien après réparation.', 'requires_validation' => false],
            ['code' => 'reforme', 'label' => 'Réforme', 'description' => 'Mise hors service définitive (réforme).', 'requires_validation' => true],
            ['code' => 'cession', 'label' => 'Cession', 'description' => 'Cession du bien à un tiers.', 'requires_validation' => true],
            ['code' => 'destruction', 'label' => 'Destruction', 'description' => 'Destruction du bien.', 'requires_validation' => true],
            ['code' => 'perte', 'label' => 'Perte', 'description' => 'Perte déclarée du bien.', 'requires_validation' => true],
            ['code' => 'sortie_definitive', 'label' => 'Sortie définitive', 'description' => 'Sortie définitive du patrimoine.', 'requires_validation' => true],
        ];

        foreach ($types as $type) {
            MovementType::updateOrCreate(['code' => $type['code']], $type);
        }
    }
}
