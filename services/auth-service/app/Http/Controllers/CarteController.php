<?php

namespace App\Http\Controllers;

use App\Services\ServiceGateway;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Carte nationale opérationnelle — lecture seule.
 *
 * La silhouette nationale est un contour vérifié (domaine public,
 * voir /credits). Les limites régionales ne sont PAS cartographiées :
 * la sélection des cinq régions se fait par liste, avec les compteurs
 * réels calculés sur les biens localisés. Aucun marqueur n'est placé
 * sur la carte : seules des données agrégées par région sont affichées.
 */
class CarteController extends Controller
{
    /**
     * Codes régionaux cohérents avec la table locations.region
     * du patrimoine-service (valeurs en base : maritime, plateaux,
     * centrale, kara, savanes).
     */
    private const REGIONS = [
        'savanes'   => 'Savanes',
        'kara'      => 'Kara',
        'centrale'  => 'Centrale',
        'plateaux'  => 'Plateaux',
        'maritime'  => 'Maritime',
    ];

    public function index(Request $request): View
    {
        $gateway = ServiceGateway::for('patrimoine');
        $region = strtolower(trim((string) $request->query('region', '')));
        $region = array_key_exists($region, self::REGIONS) ? $region : null;

        // Une seule page de 100 biens suffit pour les compteurs régionaux
        // (volume actuel faible) ; au-delà, les totaux sont indiqués
        // comme partiels plutôt que faussés.
        $result = $gateway->get($request->user(), $request, '/api/assets', [
            'per_page' => 100,
        ]);

        $assets = $result['ok'] ? ($result['data']['data'] ?? []) : [];
        $totalApi = $result['ok'] ? ($result['data']['total'] ?? count($assets)) : null;
        $partial = $totalApi !== null && $totalApi > count($assets);

        // Comptage réel par région depuis location.region des biens.
        $counts = array_fill_keys(array_keys(self::REGIONS), 0);
        $nonLocalises = 0;
        foreach ($assets as $a) {
            $r = $a['location']['region'] ?? null;
            if ($r !== null && isset($counts[$r])) {
                $counts[$r]++;
            } else {
                $nonLocalises++;
            }
        }

        $filtered = $region === null
            ? $assets
            : array_values(array_filter($assets, fn ($a) => ($a['location']['region'] ?? null) === $region));

        return view('carte.index', [
            'result' => $result,
            'regions' => self::REGIONS,
            'counts' => $counts,
            'nonLocalises' => $nonLocalises,
            'partial' => $partial,
            'region' => $region,
            'assets' => $filtered,
        ]);
    }
}
