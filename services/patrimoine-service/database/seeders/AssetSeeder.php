<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use Illuminate\Database\Seeder;

/**
 * Biens de démonstration pour les tests et la soutenance.
 */
class AssetSeeder extends Seeder
{
    public function run(): void
    {
        $lome = Location::where('name', 'Lomé')->first();
        $sokode = Location::where('name', 'Sokodé')->first();
        $vehicules = Category::where('name', 'Véhicules')->first();
        $informatique = Category::where('name', 'Informatique')->first();
        $mobilier = Category::where('name', 'Mobilier')->first();

        $assets = [
            [
                'name' => 'Toyota Land Cruiser (administration)',
                'type' => Asset::TYPE_MEUBLE,
                'category_id' => $vehicules?->id,
                'serial_number' => 'JTEBU5FJ300123456',
                'acquisition_date' => '2022-03-15',
                'acquisition_value' => 28500000,
                'condition' => Asset::CONDITION_BON,
                'status' => Asset::STATUS_ACTIF,
                'location_id' => $lome?->id,
                'assigned_service' => 'Ministère de l\'Équipement',
                'responsible_name' => 'Kossi Mensah',
            ],
            [
                'name' => 'Dell OptiPlex 7090',
                'type' => Asset::TYPE_MEUBLE,
                'category_id' => $informatique?->id,
                'serial_number' => 'DL7090-2023-0892',
                'acquisition_date' => '2023-01-10',
                'acquisition_value' => 850000,
                'condition' => Asset::CONDITION_USAGE,
                'status' => Asset::STATUS_ACTIF,
                'location_id' => $lome?->id,
                'assigned_service' => 'Direction des Ressources Humaines',
                'responsible_name' => 'Ama Koffi',
            ],
            [
                'name' => 'Bureau direction (lot de 10)',
                'type' => Asset::TYPE_MEUBLE,
                'category_id' => $mobilier?->id,
                'acquisition_date' => '2021-06-20',
                'acquisition_value' => 1500000,
                'condition' => Asset::CONDITION_BON,
                'status' => Asset::STATUS_ACTIF,
                'location_id' => $sokode?->id,
                'assigned_service' => 'Préfecture de la Centrale',
                'responsible_name' => 'Yao Agbeko',
            ],
            [
                'name' => 'Groupe électrogène 50 kVA',
                'type' => Asset::TYPE_MEUBLE,
                'category_id' => Category::where('name', 'Équipements techniques')->first()?->id,
                'serial_number' => 'GEN-50KVA-2020-14',
                'acquisition_date' => '2020-11-05',
                'acquisition_value' => 6200000,
                'condition' => Asset::CONDITION_ABIME,
                'status' => Asset::STATUS_EN_PANNE,
                'location_id' => null, // volontairement non localisé → alerte
                'assigned_service' => 'Hôpital de zone',
            ],
            [
                'name' => 'Bâtiment administratif principal',
                'type' => Asset::TYPE_IMMEUBLE,
                'category_id' => Category::where('name', 'Bâtiments')->first()?->id,
                'acquisition_date' => '2015-09-01',
                'acquisition_value' => 450000000,
                'condition' => Asset::CONDITION_USAGE,
                'status' => Asset::STATUS_ACTIF,
                'location_id' => $lome?->id,
                'assigned_service' => 'Primature',
            ],
        ];

        foreach ($assets as $data) {
            $asset = Asset::create(array_merge($data, [
                'reference' => Asset::generateReference(),
                'qr_code' => null,
            ]));
            $asset->qr_code = $asset->qrPayload();
            $asset->save();
        }
    }
}
