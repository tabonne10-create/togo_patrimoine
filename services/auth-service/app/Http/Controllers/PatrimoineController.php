<?php

namespace App\Http\Controllers;

use App\Services\ServiceGateway;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Consultation en lecture seule du patrimoine.
 * Toutes les données proviennent du patrimoine-service via
 * PatrimoineGateway (appels serveur-à-serveur) ; rien n'est
 * lu directement dans la base patrimoine.
 */
class PatrimoineController extends Controller
{
    private ServiceGateway $gateway;

    public function __construct()
    {
        $this->gateway = ServiceGateway::for('patrimoine');
    }

    /**
     * Liste paginée des biens, avec recherche.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $page = $request->integer('page', 1);

        $result = $this->gateway->get($request->user(), $request, '/api/assets', [
            'search' => $search !== '' ? $search : null,
            'page' => $page,
            'per_page' => 15,
        ]);

        $paginator = $result['ok'] ? ($result['data'] ?? []) : [];

        return view('patrimoine.index', [
            'result' => $result,
            'assets' => $paginator['data'] ?? [],
            'paginator' => $paginator,
            'search' => $search,
        ]);
    }

    /**
     * Fiche détaillée d'un bien (lecture seule).
     */
    public function show(Request $request, string $asset): View
    {
        $result = $this->gateway->get($request->user(), $request, '/api/assets/'.$asset);

        // Documents téléchargeables via documents-service (lecture seule).
        // Le service applique ses propres policies (documents.view,
        // filtrage régional) — on n'affiche que ce qu'il renvoie.
        $serviceDocs = [];
        $docsResult = ServiceGateway::for('documents')->get(
            $request->user(), $request, '/api/documents',
            ['asset_uuid' => $asset, 'status' => 'actif', 'per_page' => 50]
        );
        if ($docsResult['ok']) {
            $serviceDocs = $docsResult['data']['data'] ?? [];
        }

        return view('patrimoine.show', [
            'result' => $result,
            'asset' => $result['ok'] ? ($result['data']['asset'] ?? null) : null,
            'serviceDocs' => $serviceDocs,
            'docsStatus' => $docsResult['status'],
            'docsAvailable' => $docsResult['ok'],
        ]);
    }
}
