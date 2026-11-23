<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\ServiceGateway;
use Illuminate\Http\Request;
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
     */
    public function releve(Request $request): View
    {
        $code = $this->normalizeCode((string) $request->input('code', ''));
        $campaignId = (string) $request->input('campaign_id', '');

        if ($code === null || ! preg_match('/^[0-9a-f-]{36}$/i', $campaignId)) {
            return back()->withErrors(['scan' => 'Relevé impossible : code ou campagne invalide.']);
        }

        $result = ServiceGateway::for('inventaire')->post($request->user(), $request, '/api/scans', [
            'campaign_id' => $campaignId,
            'code' => $code,
        ]);

        AuditLogger::log('scan.releve', $request->user(), 'InventoryScan', null,
            null, ['campaign_id' => $campaignId, 'ok' => $result['ok'], 'status' => $result['status']], $request);

        return $this->result($request, null, null, [
            'releve' => $result,
            'code' => $code,
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Signale un écart sur un bien (types limités à ceux du service).
     */
    public function anomalie(Request $request): View
    {
        $campaignId = (string) $request->input('campaign_id', '');
        $assetUuid = (string) $request->input('asset_uuid', '');
        $type = (string) $request->input('type', '');
        $description = trim((string) $request->input('description', ''));

        if (! preg_match('/^[0-9a-f-]{36}$/i', $campaignId)
            || ! preg_match('/^[0-9a-f-]{36}$/i', $assetUuid)
            || ! in_array($type, self::ECART_TYPES, true)) {
            return back()->withErrors(['scan' => 'Signalement invalide : vérifiez la campagne, le bien et le type d\'écart.']);
        }

        $result = ServiceGateway::for('inventaire')->post($request->user(), $request, '/api/discrepancies', [
            'campaign_id' => $campaignId,
            'asset_uuid' => $assetUuid,
            'type' => $type,
            'description' => $description !== '' ? $description : null,
        ]);

        AuditLogger::log('scan.anomalie', $request->user(), 'InventoryDiscrepancy', null,
            null, ['campaign_id' => $campaignId, 'asset_uuid' => $assetUuid, 'type' => $type, 'ok' => $result['ok']], $request);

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
