<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCampaignRequest;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\ServiceGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Campagnes d'inventaire : consultation et écritures contrôlées
 * (création, démarrage, clôture, validation) via l'inventaire-service.
 * Les relevés et anomalies terrain restent dans le scanner ;
 * permissions revérifiées côté serveur, chaque action est auditée.
 */
class InventaireController extends Controller
{
    private ServiceGateway $gateway;

    private ServiceGateway $patrimoine;

    private NotificationService $notifications;

    public function __construct()
    {
        $this->gateway = ServiceGateway::for('inventaire');
        $this->patrimoine = ServiceGateway::for('patrimoine');
        $this->notifications = app(NotificationService::class);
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
     * Détail d'une campagne : informations + biens suivis.
     */
    public function show(Request $request, string $campaign): View
    {
        $result = $this->gateway->get($request->user(), $request, '/api/campaigns/'.$campaign);
        $itemsResult = $this->gateway->get($request->user(), $request, '/api/campaigns/'.$campaign.'/items', [
            'per_page' => 100,
        ]);

        $canManage = $request->user()->hasPermission('inventory.manage');
        $canValidate = $request->user()->hasPermission('inventory.validate');
        $isBrouillon = ($result['ok'] ? ($result['data']['campaign']['status'] ?? $result['data']['status'] ?? null) : null) === 'brouillon';

        // Biens proposables à la campagne (uniquement si ajout possible).
        $assets = [];
        if ($canManage && $isBrouillon) {
            $assetsResult = $this->patrimoine->get($request->user(), $request, '/api/assets', [
                'per_page' => 200,
            ]);
            $assets = $assetsResult['ok'] ? ($assetsResult['data']['data'] ?? $assetsResult['data'] ?? []) : [];
        }

        return view('inventaire.show', [
            'result' => $result,
            'campaign' => $result['ok'] ? ($result['data']['campaign'] ?? $result['data'] ?? null) : null,
            'itemsResult' => $itemsResult,
            'items' => $itemsResult['ok'] ? ($itemsResult['data']['data'] ?? $itemsResult['data'] ?? []) : [],
            'assets' => $assets,
            'canManage' => $canManage,
            'canValidate' => $canValidate,
        ]);
    }

    /**
     * Formulaire de création d'une campagne (permission inventory.manage).
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->hasPermission('inventory.manage'), 403);

        return view('inventaire.create', [
            'regions' => [
                'maritime' => 'Région Maritime',
                'plateaux' => 'Région des Plateaux',
                'centrale' => 'Région Centrale',
                'kara' => 'Région de la Kara',
                'savanes' => 'Région des Savanes',
            ],
        ]);
    }

    /**
     * Crée la campagne (statut brouillon) puis audite.
     */
    public function store(StoreCampaignRequest $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('inventory.manage'), 403);

        $data = $request->validated();
        $result = $this->gateway->post($request->user(), $request, '/api/campaigns', $data);

        $campaignId = $result['ok'] ? ($result['data']['campaign']['id'] ?? null) : null;
        AuditLogger::log('campaign.created', $request->user(), 'InventoryCampaign', $campaignId,
            null, ['ok' => $result['ok'], 'data' => $data], $request);

        if (! $result['ok']) {
            return back()->withInput()->withErrors([
                'campagne' => $this->message($result, 'Création de la campagne impossible.'),
            ]);
        }

        $campName = $result['data']['campaign']['name'] ?? $data['name'];
        $this->notifications->notify(
            ['inventory.manage'],
            'campaign.created',
            'Nouvelle campagne d\'inventaire créée',
            "Campagne « {$campName} » créée (brouillon).",
            '/inventaires/'.$campaignId,
            $request->user()
        );

        return redirect()
            ->route('inventaire.show', $campaignId)
            ->with('succes', 'Campagne « '.($result['data']['campaign']['name'] ?? $data['name']).' » créée (brouillon).');
    }

    /**
     * Démarre une campagne en brouillon (permission inventory.manage).
     */
    public function start(Request $request, string $campaign): RedirectResponse
    {
        return $this->transition($request, $campaign, 'start', 'inventory.manage',
            'campaign.started', 'Campagne démarrée. Les agents peuvent relever les biens.',
            ['inventory.scan'], 'campaign.started', 'Campagne d\'inventaire démarrée',
            'Une campagne est ouverte : vous pouvez enregistrer des relevés.');
    }

    /**
     * Clôture une campagne en cours : les écarts « manquant » sont
     * générés par le service pour les biens non scannés.
     */
    public function close(Request $request, string $campaign): RedirectResponse
    {
        // Notification unique agrégée (jamais une par écart).
        return $this->transition($request, $campaign, 'close', 'inventory.manage',
            'campaign.closed', 'Campagne clôturée.',
            ['inventory.manage', 'inventory.validate'], 'campaign.closed', 'Campagne d\'inventaire clôturée',
            'La campagne est clôturée et les écarts ont été générés.', true);
    }

    /**
     * Valide définitivement une campagne terminée
     * (permission inventory.validate).
     */
    public function validate(Request $request, string $campaign): RedirectResponse
    {
        return $this->transition($request, $campaign, 'validate', 'inventory.validate',
            'campaign.validated', 'Campagne validée et clôturée définitivement.',
            ['inventory.manage'], 'campaign.validated', 'Campagne d\'inventaire validée',
            'La campagne a été validée définitivement.');
    }

    /**
     * Ajoute un bien existant à une campagne en brouillon
     * (permission inventory.manage, vérifiée aussi côté service).
     */
    public function storeItem(Request $request, string $campaign): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('inventory.manage'), 403);
        abort_unless(preg_match('/^[0-9a-f-]{36}$/i', $campaign), 404);

        $data = $request->validate([
            'asset_uuid' => ['required', 'uuid'],
            'expected_service' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $result = $this->gateway->post($request->user(), $request, "/api/campaigns/{$campaign}/items", $data);

        AuditLogger::log('campaign.item.added', $request->user(), 'InventoryCampaign', $campaign,
            null, ['ok' => $result['ok'], 'asset_uuid' => $data['asset_uuid']], $request);

        if (! $result['ok']) {
            return back()->withInput()->withErrors([
                'item' => $this->message($result, 'Ajout du bien à la campagne impossible.'),
            ]);
        }

        return redirect()
            ->route('inventaire.show', $campaign)
            ->with('succes', 'Bien ajouté à la campagne.');
    }

    // ------------------------------------------------------------------

    /**
     * Transition de cycle de vie : permission dédiée, endpoint
     * /{action} du service, audit de l'action.
     */
    private function transition(Request $request, string $campaign, string $action, string $permission, string $auditAction, string $fallback, ?array $notifyPermissions = null, ?string $notifyType = null, ?string $notifyTitle = null, ?string $notifyBody = null, bool $notifyEmail = false): RedirectResponse
    {
        abort_unless($request->user()->hasPermission($permission), 403);
        abort_unless(preg_match('/^[0-9a-f-]{36}$/i', $campaign), 404);

        $result = $this->gateway->post($request->user(), $request, "/api/campaigns/{$campaign}/{$action}");

        AuditLogger::log($auditAction, $request->user(), 'InventoryCampaign', $campaign,
            null, ['ok' => $result['ok'], 'status' => $result['status']], $request);

        if (! $result['ok']) {
            return back()->withErrors([
                'campagne' => $this->message($result, 'Action impossible sur cette campagne.'),
            ]);
        }

        if ($notifyPermissions && $notifyType && $notifyTitle) {
            $this->notifications->notify(
                $notifyPermissions,
                $notifyType,
                $notifyTitle,
                $notifyBody,
                '/inventaires/'.$campaign,
                $request->user(),
                $notifyEmail
            );
        }

        return redirect()
            ->route('inventaire.show', $campaign)
            ->with('succes', $result['data']['message'] ?? $fallback);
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
            return 'Campagne introuvable ou déjà clôturée.';
        }
        if ($result['status'] === 422) {
            return 'Action refusée : '.($result['message'] !== '' ? $result['message'] : 'état de campagne incompatible.');
        }

        return $result['message'] !== '' ? $result['message'] : $fallback;
    }
}
