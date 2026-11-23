<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMovementRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\ServiceGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mouvements patrimoniaux : consultation (lecture seule) et écritures
 * contrôlées via le mouvements-service (création, validation, rejet).
 * Le code saisi est résolu en uuid auprès du patrimoine-service ;
 * les permissions sont revérifiées côté serveur à chaque requête.
 */
class MouvementsController extends Controller
{
    private ServiceGateway $gateway;

    private NotificationService $notifications;

    public function __construct()
    {
        $this->gateway = ServiceGateway::for('mouvements');
        $this->notifications = app(NotificationService::class);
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
     * Détail d'un mouvement.
     */
    public function show(Request $request, string $movement): View
    {
        $result = $this->gateway->get($request->user(), $request, '/api/movements/'.$movement);

        return view('mouvements.show', [
            'result' => $result,
            'movement' => $result['ok'] ? ($result['data']['movement'] ?? null) : null,
            'canValidate' => $request->user()->hasPermission('movements.validate'),
        ]);
    }

    /**
     * Formulaire de création d'un mouvement (permission movements.create).
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->hasPermission('movements.create'), 403);

        return view('mouvements.create');
    }

    /**
     * Crée le mouvement auprès du mouvements-service.
     * Le code du bien est résolu via le patrimoine-service ;
     * l'opération choisie détermine l'endpoint et le payload.
     */
    public function store(StoreMovementRequest $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('movements.create'), 403);

        $data = $request->validated();
        $operation = $data['operation'];

        // Résolution du code saisi (référence, n° série, QR, uuid)
        // en identifiant interne du bien.
        $code = trim((string) $data['asset_code']);
        if (str_contains($code, '/') || str_contains($code, '\\') || str_contains($code, '..')) {
            return back()->withInput()->withErrors([
                'asset_code' => 'Code de bien invalide.',
            ]);
        }

        $lookup = ServiceGateway::for('patrimoine')->get(
            $request->user(), $request,
            '/api/assets/lookup/'.rawurlencode($code)
        );

        $assetUuid = $lookup['ok'] ? ($lookup['data']['asset']['id'] ?? null) : null;
        if (! $assetUuid) {
            return back()->withInput()->withErrors([
                'asset_code' => 'Bien introuvable pour ce code. Vérifiez la référence ou le QR code.',
            ]);
        }

        [$path, $payload] = $this->payloadFor($operation, $data, $assetUuid);

        $result = $this->gateway->post($request->user(), $request, $path, $payload);

        $movementId = $result['ok'] ? ($result['data']['movement']['id'] ?? null) : null;
        AuditLogger::log('movement.created', $request->user(), 'Movement', $movementId,
            null, ['operation' => $operation, 'asset_uuid' => $assetUuid, 'ok' => $result['ok'], 'data' => $payload], $request);

        if (! $result['ok']) {
            return back()->withInput()->withErrors([
                'mouvement' => $this->message($result, 'Création du mouvement impossible.'),
            ]);
        }

        $this->notifications->notify(
            ['movements.validate'],
            'movement.created',
            'Nouveau mouvement en attente de validation',
            "Opération : {$operation} — bien « {$code} ».",
            '/mouvements/'.$movementId,
            $request->user()
        );

        return redirect()
            ->route('mouvements.show', $movementId)
            ->with('succes', $result['data']['message'] ?? 'Mouvement créé et en attente de validation.');
    }

    /**
     * Valide un mouvement en attente (permission movements.validate).
     */
    public function validate(Request $request, string $movement): RedirectResponse
    {
        return $this->review($request, $movement, 'validate', 'movement.validated', 'Mouvement validé.');
    }

    /**
     * Rejette un mouvement en attente (permission movements.validate).
     */
    public function reject(Request $request, string $movement): RedirectResponse
    {
        return $this->review($request, $movement, 'reject', 'movement.rejected', 'Mouvement rejeté.');
    }

    // ------------------------------------------------------------------

    /**
     * Route le payload vers l'endpoint correspondant à l'opération.
     *
     * @return array{0: string, 1: array}
     */
    private function payloadFor(string $operation, array $data, string $assetUuid): array
    {
        $comment = $data['comment'] ?? null;
        $date = $data['movement_date'] ?? null;

        return match ($operation) {
            'affectation' => ['/api/assignments', [
                'asset_uuid' => $assetUuid,
                'from_service' => $data['from_service'] ?? null,
                'to_service' => $data['to_service'],
                'motif' => $data['motif'],
                'movement_date' => $date,
                'comment' => $comment,
            ]],
            'transfert' => ['/api/transfers', [
                'asset_uuid' => $assetUuid,
                'from_service' => $data['from_service'] ?? null,
                'to_service' => $data['to_service'],
                'motif' => $data['motif'],
                'movement_date' => $date,
                'comment' => $comment,
            ]],
            'reparation' => ['/api/repairs', [
                'asset_uuid' => $assetUuid,
                'description' => $data['description'],
                'motif' => $data['motif'],
                'cost' => $data['cost'] ?? null,
                'movement_date' => $date,
                'comment' => $comment,
            ]],
            default => ['/api/write-offs', [ // reforme, cession, destruction, perte, sortie_definitive
                'asset_uuid' => $assetUuid,
                'writeoff_type' => $operation,
                'decision_reference' => $data['decision_reference'] ?? null,
                'effective_date' => $date,
                'motif' => $data['motif'],
                'comment' => $comment,
            ]],
        };
    }

    /**
     * Validation ou rejet : même garde, endpoint et audit distincts.
     */
    private function review(Request $request, string $movement, string $action, string $auditAction, string $success): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('movements.validate'), 403);
        abort_unless(preg_match('/^[0-9a-f-]{36}$/i', $movement), 404);

        $comment = trim((string) $request->input('comment', ''));
        $result = $this->gateway->post($request->user(), $request, "/api/movements/{$movement}/{$action}", [
            'comment' => $comment !== '' ? $comment : null,
        ]);

        AuditLogger::log($auditAction, $request->user(), 'Movement', $movement,
            null, ['ok' => $result['ok'], 'comment' => $comment !== '' ? $comment : null], $request);

        if (! $result['ok']) {
            return back()->withErrors([
                'mouvement' => $this->message($result, 'Action impossible sur ce mouvement.'),
            ]);
        }

        // Notification ciblée à l'auteur du mouvement
        // (requested_by = uuid du compte auth, via /api/auth/me).
        $authorId = $result['data']['movement']['requested_by'] ?? null;
        $author = $authorId ? User::find($authorId) : null;
        if ($author && $author->id !== $request->user()->id) {
            $this->notifications->notifyUser(
                $author,
                $action === 'validate' ? 'movement.validated' : 'movement.rejected',
                $action === 'validate' ? 'Votre mouvement a été validé' : 'Votre mouvement a été rejeté',
                $comment !== '' ? "Commentaire : {$comment}" : null,
                '/mouvements/'.$movement,
                true
            );
        }

        return redirect()
            ->route('mouvements.show', $movement)
            ->with('succes', $result['data']['message'] ?? $success);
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
            return 'Élément introuvable ou déjà traité.';
        }
        if ($result['status'] === 422) {
            return 'Action refusée par le service : '.($result['message'] !== '' ? $result['message'] : 'état incompatible.');
        }

        return $result['message'] !== '' ? $result['message'] : $fallback;
    }
}
