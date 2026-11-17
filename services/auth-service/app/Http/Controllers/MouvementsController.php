<?php

namespace App\Http\Controllers;

use App\Services\ServiceGateway;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Consultation en lecture seule des mouvements patrimoniaux.
 * Données issues du mouvements-service via ServiceGateway
 * (appels serveur-à-serveur, aucun accès direct à sa base).
 */
class MouvementsController extends Controller
{
    private ServiceGateway $gateway;

    public function __construct()
    {
        $this->gateway = ServiceGateway::for('mouvements');
    }

    /**
     * Liste paginée des mouvements, avec filtres.
     */
    public function index(Request $request): View
    {
        $filters = [
            'status' => $request->query('status'),
            'type' => $request->query('type'),
            'region' => $request->query('region'),
            'search' => trim((string) $request->query('search', '')) ?: null,
            'page' => $request->integer('page', 1),
            'per_page' => 15,
        ];

        $result = $this->gateway->get($request->user(), $request, '/api/movements', $filters);

        $paginator = $result['ok'] ? ($result['data'] ?? []) : [];

        return view('mouvements.index', [
            'result' => $result,
            'movements' => $paginator['data'] ?? [],
            'paginator' => $paginator,
            'filters' => $filters,
        ]);
    }

    /**
     * Détail d'un mouvement (lecture seule).
     */
    public function show(Request $request, string $movement): View
    {
        $result = $this->gateway->get($request->user(), $request, '/api/movements/'.$movement);

        return view('mouvements.show', [
            'result' => $result,
            'movement' => $result['ok'] ? ($result['data']['movement'] ?? null) : null,
        ]);
    }
}
