<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Services\AuditLogger;
use App\Services\ServiceGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Patrimoine : consultation (lecture seule) et écritures contrôlées
 * (création / modification) via le patrimoine-service.
 * Toutes les données transitent par ServiceGateway (appels
 * serveur-à-serveur) ; les permissions sont revérifiées côté
 * serveur à chaque requête et chaque écriture est auditée.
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
     * Fiche détaillée d'un bien.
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
            'canUpdate' => $request->user()->hasPermission('assets.update'),
            'canManageDocs' => $request->user()->hasPermission('documents.manage'),
        ]);
    }

    /**
     * Formulaire de création d'un bien (permission assets.create).
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->hasPermission('assets.create'), 403);

        return view('patrimoine.create', $this->formOptions($request));
    }

    /**
     * Crée le bien auprès du patrimoine-service puis audite.
     */
    public function store(StoreAssetRequest $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('assets.create'), 403);

        $data = $request->validated();
        $result = $this->gateway->post($request->user(), $request, '/api/assets', $data);

        $assetId = $result['ok'] ? ($result['data']['asset']['id'] ?? null) : null;
        AuditLogger::log('asset.created', $request->user(), 'Asset', $assetId,
            null, ['ok' => $result['ok'], 'data' => $data], $request);

        if (! $result['ok']) {
            return back()->withInput()->withErrors([
                'bien' => $this->message($result, 'Création impossible.'),
            ]);
        }

        return redirect()
            ->route('patrimoine.show', $assetId)
            ->with('succes', 'Bien « '.($result['data']['asset']['reference'] ?? $data['name']).' » créé avec succès.');
    }

    /**
     * Formulaire de modification d'un bien (permission assets.update).
     */
    public function edit(Request $request, string $asset): View
    {
        abort_unless($request->user()->hasPermission('assets.update'), 403);

        $result = $this->gateway->get($request->user(), $request, '/api/assets/'.$asset);

        if (! $result['ok'] || empty($result['data']['asset'])) {
            abort(404);
        }

        return view('patrimoine.edit', array_merge(
            $this->formOptions($request),
            ['asset' => $result['data']['asset']]
        ));
    }

    /**
     * Met à jour le bien. L'audit conserve anciennes et nouvelles
     * valeurs des champs réellement modifiés.
     */
    public function update(UpdateAssetRequest $request, string $asset): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('assets.update'), 403);

        $data = $request->validated();

        // Anciennes valeurs : lecture préalable de la fiche.
        $before = $this->gateway->get($request->user(), $request, '/api/assets/'.$asset);
        $oldAsset = $before['ok'] ? ($before['data']['asset'] ?? []) : [];
        $oldValues = collect($oldAsset)->only(array_keys($data))->toArray();

        $result = $this->gateway->patch($request->user(), $request, '/api/assets/'.$asset, $data);

        AuditLogger::log('asset.updated', $request->user(), 'Asset', $asset,
            $oldValues, ['ok' => $result['ok'], 'changes' => $data], $request);

        if (! $result['ok']) {
            return back()->withInput()->withErrors([
                'bien' => $this->message($result, 'Modification impossible.'),
            ]);
        }

        return redirect()
            ->route('patrimoine.show', $asset)
            ->with('succes', 'Fiche du bien mise à jour.');
    }

    // ------------------------------------------------------------------

    /**
     * Options des formulaires : catégories et localisations actives.
     * Si le service est injoignable, les listes restent vides et le
     * formulaire le signale sans bloquer la saisie.
     */
    private function formOptions(Request $request): array
    {
        $cats = $this->gateway->get($request->user(), $request, '/api/categories');
        $locs = $this->gateway->get($request->user(), $request, '/api/locations', ['per_page' => 200]);

        return [
            'categories' => $cats['ok'] ? ($cats['data']['categories'] ?? []) : [],
            'locations' => $locs['ok'] ? ($locs['data']['data'] ?? []) : [],
            'optionsOk' => $cats['ok'] && $locs['ok'],
        ];
    }

    /**
     * Message d'erreur explicite, sans détail technique interne.
     */
    private function message(array $result, string $fallback): string
    {
        if ($result['status'] === 403) {
            return 'Votre compte ne dispose pas de la permission nécessaire pour cette action.';
        }
        if ($result['status'] === 404) {
            return 'Élément introuvable ou déjà retiré.';
        }
        if ($result['status'] === 422) {
            return 'Données invalides : '.($result['message'] !== '' ? $result['message'] : 'vérifiez le formulaire.');
        }

        return $result['message'] !== '' ? $result['message'] : $fallback;
    }
}
