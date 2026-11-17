<?php

namespace App\Http\Controllers;

use App\Services\PatrimoineGateway;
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
    public function __construct(private PatrimoineGateway $gateway) {}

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

        return view('patrimoine.show', [
            'result' => $result,
            'asset' => $result['ok'] ? ($result['data']['asset'] ?? null) : null,
        ]);
    }
}
