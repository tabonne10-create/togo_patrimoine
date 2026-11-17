<?php

namespace App\Http\Controllers;

use App\Services\ServiceGateway;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Consultation en lecture seule des campagnes d'inventaire.
 * Données issues de l'inventaire-service via ServiceGateway
 * (appels serveur-à-serveur, aucun accès direct à sa base).
 */
class InventaireController extends Controller
{
    private ServiceGateway $gateway;

    public function __construct()
    {
        $this->gateway = ServiceGateway::for('inventaire');
    }

    /**
     * Liste paginée des campagnes d'inventaire.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $result = $this->gateway->get($request->user(), $request, '/api/campaigns', [
            'search' => $search !== '' ? $search : null,
            'status' => $status,
            'page' => $request->integer('page', 1),
            'per_page' => 15,
        ]);

        $paginator = $result['ok'] ? ($result['data'] ?? []) : [];

        return view('inventaire.index', [
            'result' => $result,
            'campaigns' => $paginator['data'] ?? [],
            'paginator' => $paginator,
            'search' => $search,
            'status' => $status,
        ]);
    }

    /**
     * Détail d'une campagne : informations + biens suivis (lecture seule).
     */
    public function show(Request $request, string $campaign): View
    {
        $result = $this->gateway->get($request->user(), $request, '/api/campaigns/'.$campaign);
        $itemsResult = $this->gateway->get($request->user(), $request, '/api/campaigns/'.$campaign.'/items', [
            'per_page' => 100,
        ]);

        return view('inventaire.show', [
            'result' => $result,
            'campaign' => $result['ok'] ? ($result['data']['campaign'] ?? $result['data'] ?? null) : null,
            'itemsResult' => $itemsResult,
            'items' => $itemsResult['ok'] ? ($itemsResult['data']['data'] ?? $itemsResult['data'] ?? []) : [],
        ]);
    }
}
