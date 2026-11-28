<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\ServiceGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Scanner de biens — interface mobile-first pour les agents de terrain.
 *
 * - Lecture : résolution du code via patrimoine-service (lookup).
 * - Relevé : déclaration enregistrée via inventaire-service (campagne
 *   ouverte requise, permission inventory.scan vérifiée côté service).
 * - Écart : signalement via inventaire-service (types définis par le
 *   service, aucune invention de statut).
 *
 * Le scan n'est jamais une preuve physique : il enregistre une
 * déclaration d'un utilisateur autorisé.
 */
class ScanController extends Controller
{
    private const ECART_TYPES = ['endommage', 'localisation_douteuse'];

    public function index(Request $request): View
    {
        return view('scan.index', [
            'campaigns' => $this->openCampaigns($request),
            'canScan' => $request->user()->hasPermission('inventory.scan'),
        ]);
    }

    /**
     * Vérifie un code scanné ou saisi et affiche la fiche autorisée.
     */
    public function verify(Request $request): View
    {
        $code = $this->normalizeCode((string) $request->input('code', ''));

        if ($code === null) {
            return $this->result($request, null, 'Code invalide : vide, trop long ou format non reconnu.', []);
        }

        $lookup = $this->lookupAsset($request, $code);

        AuditLogger::log('scan.verify', $request->user(), 'Asset', $lookup['asset']['id'] ?? null,
            null, ['code' => $code, 'status' => $lookup['status']], $request);

        return $this->result($request, $lookup, null, ['code' => $code]);
    }

    /**
     * Enregistre un relevé de scan dans une campagne ouverte.
     * Le résultat (trouvé / absent / inconnu) est décidé par le service.
     * Répond en JSON quand la requête l'attend (outbox hors ligne).
     */
    public function releve(Request $request): View|JsonResponse|RedirectResponse
    {
        $code = $this->normalizeCode((string) $request->input('code', ''));
        $campaignId = (string) $request->input('campaign_id', '');
        $clientRef = $request->input('client_ref');
        $scannedAt = $request->input('scanned_at');

        $validRef = $clientRef === null || $clientRef === '' || Str::isUuid((string) $clientRef);
        $validDate = $scannedAt === null || $scannedAt === ''
            || strtotime((string) $scannedAt) !== false;

        if ($code === null || ! preg_match('/^[0-9a-f-]{36}$/i', $campaignId)
            || ! $validRef || ! $validDate) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Relevé impossible : code, campagne, référence ou horodatage invalide.',
                ], 422);
            }

            return back()->withErrors(['scan' => 'Relevé impossible : code ou campagne invalide.']);
        }

        $payload = [
            'campaign_id' => $campaignId,
            'code' => $code,
        ];
        if ($validRef && $clientRef) {
            $payload['client_ref'] = (string) $clientRef;
        }
        if ($validDate && $scannedAt) {
            $payload['scanned_at'] = (string) $scannedAt;
        }

        $result = ServiceGateway::for('inventaire')->post($request->user(), $request, '/api/scans', $payload);

        AuditLogger::log('scan.releve', $request->user(), 'InventoryScan', null,
            null, ['campaign_id' => $campaignId, 'client_ref' => $payload['client_ref'] ?? null,
                'ok' => $result['ok'], 'status' => $result['status']], $request);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['ok'],
                'status' => $result['status'],
                'message' => $result['message'],
                'data' => $result['data'],
            ], $result['ok'] ? 200 : ($result['status'] >= 400 ? $result['status'] : 422));
        }

        return $this->result($request, null, null, [
            'releve' => $result,
            'code' => $code,
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Synchronisation hors ligne : rejoue un batch de relevés groupés
     * par campagne vers /api/scans/sync. Chaque entrée porte un
     * client_ref stable — le service garantit l'idempotence.
     */
    public function sync(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()->hasPermission('inventory.scan')
                || $request->user()->hasPermission('inventory.manage'),
            403
        );

        $data = $request->validate([
            'scans' => ['required', 'array', 'min:1', 'max:500'],
            'scans.*.client_ref' => ['required', 'uuid'],
            'scans.*.campaign_id' => ['required', 'uuid'],
            'scans.*.code' => ['required', 'string', 'max:500'],
            'scans.*.scanned_at' => ['nullable', 'date'],
            'scans.*.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'scans.*.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'scans.*.device_id' => ['nullable', 'string', 'max:100'],
            'scans.*.notes' => ['nullable', 'string', 'max:2000'],
            'scans.*.source' => ['nullable', 'string', 'max:10'],
        ]);

        // Regroupement par campagne : /api/scans/sync est mono-campagne.
        $byCampaign = [];
        foreach ($data['scans'] as $scan) {
            $byCampaign[$scan['campaign_id']][] = $scan;
        }

        $gateway = ServiceGateway::for('inventaire');
        $results = [];
        $processed = 0;
        $duplicates = 0;
        $failed = 0;

        foreach ($byCampaign as $campaignId => $scans) {
            // Le contrat service plafonne à 500 scans par appel.
            foreach (array_chunk($scans, 500) as $chunk) {
                $result = $gateway->post($request->user(), $request, '/api/scans/sync', [
                    'campaign_id' => $campaignId,
                    'scans' => array_map(fn ($s) => [
                        'client_ref' => $s['client_ref'],
                        'code' => $s['code'],
                        'scanned_at' => $s['scanned_at'] ?? null,
                        'latitude' => $s['latitude'] ?? null,
                        'longitude' => $s['longitude'] ?? null,
                        'device_id' => $s['device_id'] ?? null,
                        'notes' => $s['notes'] ?? null,
                        'source' => $s['source'] ?? null,
                    ], $chunk),
                ]);

                if (! $result['ok']) {
                    // Campagne entière en échec : chaque scan est en échec.
                    foreach ($chunk as $s) {
                        $results[$s['client_ref']] = [
                            'status' => 'error',
                            'error' => $result['message'] !== '' ? $result['message'] : 'Synchronisation refusée.',
                        ];
                        $failed++;
                    }
                    continue;
                }

                $details = $result['data']['details'] ?? [];
                $failures = $result['data']['failures'] ?? [];
                $failureByRef = [];
                foreach ($failures as $f) {
                    $failureByRef[$f['client_ref'] ?? ''] = $f['error'] ?? 'Erreur inconnue';
                }

                foreach ($chunk as $s) {
                    $ref = $s['client_ref'];
                    if (isset($failureByRef[$ref])) {
                        $results[$ref] = ['status' => 'error', 'error' => $failureByRef[$ref]];
                        $failed++;
                        continue;
                    }
                    $detail = collect($details)->firstWhere('client_ref', $ref);
                    if ($detail) {
                        $results[$ref] = [
                            'status' => 'ok',
                            'result' => $detail['result'] ?? null,
                            'duplicate' => (bool) ($detail['duplicate'] ?? false),
                        ];
                        $detail['duplicate'] ? $duplicates++ : $processed++;
                    } else {
                        $results[$ref] = ['status' => 'error', 'error' => 'Résultat absent de la réponse.'];
                        $failed++;
                    }
                }
            }
        }

        AuditLogger::log('scan.sync', $request->user(), 'InventoryScan', null,
            null, ['campaigns' => count($byCampaign), 'scans' => count($data['scans']),
                'processed' => $processed, 'duplicates' => $duplicates, 'failed' => $failed], $request);

        return response()->json([
            'ok' => $failed === 0,
            'processed' => $processed,
            'duplicates' => $duplicates,
            'failed' => $failed,
            'results' => $results,
        ]);
    }

    /**
     * Signale un écart sur un bien (types limités à ceux du service).
     * Accepte asset_uuid OU un code brut résolu côté serveur — un agent
     * peut signaler un bien endommagé sans vérification préalable.
     * Répond en JSON quand la requête l'attend (outbox hors ligne).
     */
    public function anomalie(Request $request): View|JsonResponse|RedirectResponse
    {
        $campaignId = (string) $request->input('campaign_id', '');
        $assetUuid = (string) $request->input('asset_uuid', '');
        $code = $this->normalizeCode((string) $request->input('code', ''));
        $type = (string) $request->input('type', '');
        $description = trim((string) $request->input('description', ''));
        $clientRef = $request->input('client_ref');

        $validRef = $clientRef === null || $clientRef === '' || Str::isUuid((string) $clientRef);
        $hasAsset = preg_match('/^[0-9a-f-]{36}$/i', $assetUuid) === 1;
        $hasCode = $code !== null && $code !== '';

        if (! preg_match('/^[0-9a-f-]{36}$/i', $campaignId)
            || (! $hasAsset && ! $hasCode)
            || ! in_array($type, self::ECART_TYPES, true)
            || ! $validRef) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Signalement invalide : vérifiez la campagne, le bien (uuid ou code) et le type d\'écart.',
                ], 422);
            }

            return back()->withErrors(['scan' => 'Signalement invalide : vérifiez la campagne, le bien et le type d\'écart.']);
        }

        // Code brut sans uuid connu : résolution serveur au moment du
        // signalement (ou du rejeu hors ligne). Code non résolu →
        // écart enregistré sans bien rattaché, code tracé dans la
        // description pour le traitement ultérieur.
        if (! $hasAsset && $hasCode) {
            $lookup = $this->lookupAsset($request, $code);
            if (($lookup['asset']['id'] ?? null)) {
                $assetUuid = $lookup['asset']['id'];
            } else {
                $assetUuid = '';
                $description = trim("[Code non résolu : {$code}] ".$description);
            }
        }

        $payload = [
            'campaign_id' => $campaignId,
            'type' => $type,
            'description' => $description !== '' ? $description : null,
        ];
        if ($assetUuid !== '') {
            $payload['asset_uuid'] = $assetUuid;
        }
        if ($validRef && $clientRef) {
            $payload['client_ref'] = (string) $clientRef;
        }

        $result = ServiceGateway::for('inventaire')->post($request->user(), $request, '/api/discrepancies', $payload);

        AuditLogger::log('scan.anomalie', $request->user(), 'InventoryDiscrepancy', null,
            null, ['campaign_id' => $campaignId, 'asset_uuid' => $assetUuid ?: null,
                'client_ref' => $payload['client_ref'] ?? null, 'type' => $type, 'ok' => $result['ok']], $request);

        if ($result['ok']) {
            app(NotificationService::class)->notify(
                ['inventory.manage'],
                'scan.anomalie',
                'Écart signalé dans une campagne d\'inventaire',
                "Type d'écart : {$type}.",
                '/inventaires/'.$campaignId,
                $request->user(),
                true
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['ok'],
                'status' => $result['status'],
                'message' => $result['message'],
                'data' => $result['data'],
            ], $result['ok'] ? 200 : ($result['status'] >= 400 ? $result['status'] : 422));
        }

        return $this->result($request, null, null, [
            'anomalie' => $result,
            'asset_uuid' => $assetUuid,
        ]);
    }

    // ------------------------------------------------------------------

    /**
     * Normalise le code scanné : jamais d'URL suivie, jamais de chemin.
     * Accepte : uuid nu, payload « togopatrim://asset/{uuid} », référence,
     * n° de série ou QR code métier.
     */
    private function normalizeCode(string $raw): ?string
    {
        $code = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $raw) ?? '');

        if ($code === '' || mb_strlen($code) > 200) {
            return null;
        }

        // Payload QR métier : on n'extrait que l'uuid, jamais l'URL.
        if (preg_match('/asset\/([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})/i', $code, $m)) {
            return $m[1];
        }

        // Séparateurs de chemin refusés : le code part en segment d'URL
        // encodé, mais on bloque les formes ambiguës par sécurité.
        if (str_contains($code, '/') || str_contains($code, '\\') || str_contains($code, '..')) {
            return null;
        }

        return $code;
    }

    /**
     * Résout le code auprès du patrimoine-service puis charge la fiche
     * complète (historique inclus) si le bien existe.
     *
     * @return array{status: string, asset: ?array}
     */
    private function lookupAsset(Request $request, string $code): array
    {
        $gateway = ServiceGateway::for('patrimoine');
        $lookup = $gateway->get($request->user(), $request, '/api/assets/lookup/'.rawurlencode($code));

        if (! $lookup['ok']) {
            return ['status' => match (true) {
                $lookup['status'] === 404 => 'not_found',
                $lookup['status'] === 403 => 'forbidden',
                default => 'unavailable',
            }, 'asset' => null];
        }

        $asset = $lookup['data']['asset'] ?? null;
        if (! $asset || empty($asset['id'])) {
            return ['status' => 'not_found', 'asset' => null];
        }

        // Fiche complète : historique récent, documents, localisations.
        $show = $gateway->get($request->user(), $request, '/api/assets/'.$asset['id']);
        if ($show['ok']) {
            $full = $show['data']['asset'] ?? $show['data'] ?? [];
            $asset = array_merge($asset, is_array($full) ? $full : []);
        }

        return ['status' => 'ok', 'asset' => $asset];
    }

    /**
     * Campagnes ouvertes visibles par l'utilisateur (pour le relevé).
     */
    private function openCampaigns(Request $request): array
    {
        if (! $request->user()->hasPermission('inventory.scan')) {
            return [];
        }

        $result = ServiceGateway::for('inventaire')->get($request->user(), $request, '/api/campaigns', [
            'status' => 'en_cours',
            'per_page' => 50,
        ]);

        return $result['ok'] ? ($result['data']['data'] ?? []) : [];
    }

    private function result(Request $request, ?array $lookup, ?string $error, array $extra = []): View
    {
        return view('scan.result', [
            'lookup' => $lookup,
            'asset' => $lookup['asset'] ?? null,
            'error' => $error,
            'extra' => $extra,
            'campaigns' => $this->openCampaigns($request),
            'canScan' => $request->user()->hasPermission('inventory.scan'),
        ]);
    }
}
