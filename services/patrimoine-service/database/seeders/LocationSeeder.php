<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Seed des 5 régions du Togo + villes/communes principales.
     */
    public function run(): void
    {
        $locations = [
            // --- Régions ---
            ['name' => 'Région Maritime', 'type' => Location::TYPE_REGION, 'region' => 'maritime', 'latitude' => 6.3703, 'longitude' => 1.4009],
            ['name' => 'Région des Plateaux', 'type' => Location::TYPE_REGION, 'region' => 'plateaux', 'latitude' => 7.0100, 'longitude' => 1.2000],
            ['name' => 'Région Centrale', 'type' => Location::TYPE_REGION, 'region' => 'centrale', 'latitude' => 8.6167, 'longitude' => 1.1333],
            ['name' => 'Région de la Kara', 'type' => Location::TYPE_REGION, 'region' => 'kara', 'latitude' => 9.5500, 'longitude' => 1.1833],
            ['name' => 'Région des Savanes', 'type' => Location::TYPE_REGION, 'region' => 'savanes', 'latitude' => 10.3167, 'longitude' => 0.6833],

            // --- Villes principales ---
            ['name' => 'Lomé', 'type' => Location::TYPE_VILLE, 'region' => 'maritime', 'prefecture' => 'Lomé', 'latitude' => 6.1725, 'longitude' => 1.2314],
            ['name' => 'Aného', 'type' => Location::TYPE_VILLE, 'region' => 'maritime', 'prefecture' => 'Lacs', 'latitude' => 6.2214, 'longitude' => 1.5958],
            ['name' => 'Vogan', 'type' => Location::TYPE_VILLE, 'region' => 'maritime', 'prefecture' => 'Vo', 'latitude' => 6.3500, 'longitude' => 1.4833],
            ['name' => 'Atakpamé', 'type' => Location::TYPE_VILLE, 'region' => 'plateaux', 'prefecture' => 'Ogou', 'latitude' => 7.5333, 'longitude' => 1.1333],
            ['name' => 'Kpalimé', 'type' => Location::TYPE_VILLE, 'region' => 'plateaux', 'prefecture' => 'Kloto', 'latitude' => 6.9000, 'longitude' => 0.6333],
            ['name' => 'Sokodé', 'type' => Location::TYPE_VILLE, 'region' => 'centrale', 'prefecture' => 'Tchaoudjo', 'latitude' => 8.9833, 'longitude' => 1.1167],
            ['name' => 'Bassar', 'type' => Location::TYPE_VILLE, 'region' => 'centrale', 'prefecture' => 'Bassar', 'latitude' => 9.2500, 'longitude' => 0.7833],
            ['name' => 'Kara', 'type' => Location::TYPE_VILLE, 'region' => 'kara', 'prefecture' => 'Kara', 'latitude' => 9.5500, 'longitude' => 1.1833],
            ['name' => 'Bafilo', 'type' => Location::TYPE_VILLE, 'region' => 'kara', 'prefecture' => 'Bafilo', 'latitude' => 10.3167, 'longitude' => 0.9167],
            ['name' => 'Dapaong', 'type' => Location::TYPE_VILLE, 'region' => 'savanes', 'prefecture' => 'Tône', 'latitude' => 10.8333, 'longitude' => 0.1833],
            ['name' => 'Mandouri', 'type' => Location::TYPE_VILLE, 'region' => 'savanes', 'prefecture' => 'Cinkassé', 'latitude' => 10.4000, 'longitude' => -0.3833],
        ];

        foreach ($locations as $data) {
            Location::updateOrCreate(
                ['name' => $data['name'], 'type' => $data['type']],
                $data
            );
        }
    }
}
