<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Catégories de biens publics togolais.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Véhicules', 'icon' => '🚗', 'description' => 'Voitures, motos, camions, bus administratifs'],
            ['name' => 'Informatique', 'icon' => '💻', 'description' => 'Ordinateurs, imprimantes, serveurs, réseau'],
            ['name' => 'Mobilier', 'icon' => '🪑', 'description' => 'Bureaux, chaises, armoires, tables'],
            ['name' => 'Équipements techniques', 'icon' => '🔧', 'description' => 'Machines, outils, matériel de laboratoire'],
            ['name' => 'Bâtiments', 'icon' => '🏢', 'description' => 'Bureaux, écoles, hôpitaux, structures publiques'],
            ['name' => 'Terrains', 'icon' => '🗺️', 'description' => 'Parcelles, domaines, espaces publics'],
            ['name' => 'Infrastructure', 'icon' => '🌉', 'description' => 'Routes, ponts, adductions, éclairage public'],
        ];

        foreach ($categories as $data) {
            Category::updateOrCreate(['name' => $data['name']], $data);
        }
    }
}
