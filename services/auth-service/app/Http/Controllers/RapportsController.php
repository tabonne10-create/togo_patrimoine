<?php

namespace App\Http\Controllers;

use App\Services\ServiceGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Rapports — agrégats calculés sur des données réelles des services.
 *
 * Aucun chiffre n'est inventé : chaque tableau reflète les enregistrements
 * renvoyés par les APIs (ou indique explicitement que la source est
 * injoignable). L'export n'est pas implémenté dans cette version.
 */
class RapportsController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('reports.view'), 403);

        // --- Patrimoine : répartition par région et par état ---
        $patrimoine = ServiceGateway::for('patrimoine')->get($request->user(), $request, '/api/assets', ['per_page' => 100]);
        $assets = $patrimoine['ok'] ? ($patrimoine['data']['data'] ?? []) : [];
        $patrimoinePartial = $patrimoine['ok'] && ($patrimoine['data']['total'] ?? 0) > count($assets);

        $parRegion = [];
        $parEtat = [];
        foreach ($assets as $a) {
            $region = $a['location']['region'] ?? 'non_localise';
            $parRegion[$region] = ($parRegion[$region] ?? 0) + 1;
            $etat = $a['condition'] ?? 'inconnu';
            $parEtat[$etat] = ($parEtat[$etat] ?? 0) + 1;
        }

        // --- Mouvements : répartition par statut ---
        $mouvements = ServiceGateway::for('mouvements')->get($request->user(), $request, '/api/movements', ['per_page' => 100]);
        $mvtList = $mouvements['ok'] ? ($mouvements['data']['data'] ?? $mouvements['data'] ?? []) : [];
        $parStatutMvt = [];
        foreach ($mvtList as $m) {
            $s = $m['status'] ?? 'inconnu';
            $parStatutMvt[$s] = ($parStatutMvt[$s] ?? 0) + 1;
        }

        // --- Inventaires : campagnes et avancement ---
        $inventaire = ServiceGateway::for('inventaire')->get($request->user(), $request, '/api/campaigns', ['per_page' => 100]);
        $campagnes = $inventaire['ok'] ? ($inventaire['data']['data'] ?? $inventaire['data'] ?? []) : [];
        $parStatutCampagne = [];
        foreach ($campagnes as $c) {
            $s = $c['status'] ?? 'inconnu';
            $parStatutCampagne[$s] = ($parStatutCampagne[$s] ?? 0) + 1;
        }

        return view('rapports.index', [
            'patrimoineOk' => $patrimoine['ok'],
            'mouvementsOk' => $mouvements['ok'],
            'inventaireOk' => $inventaire['ok'],
            'nbBiens' => count($assets),
            'patrimoinePartial' => $patrimoinePartial,
            'parRegion' => $parRegion,
            'parEtat' => $parEtat,
            'parStatutMvt' => $parStatutMvt,
            'nbMouvements' => count($mvtList),
            'campagnes' => $campagnes,
            'parStatutCampagne' => $parStatutCampagne,
            'canExport' => $request->user()->hasPermission('reports.export'),
        ]);
    }
}
