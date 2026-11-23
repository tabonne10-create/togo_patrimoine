<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScanRequest;
use App\Http\Requests\SyncScansRequest;
use App\Models\InventoryCampaign;
use App\Models\InventoryScan;
use App\Policies\CampaignPolicy;
use App\Services\ScanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ScanController extends Controller
{
    public function __construct(private ScanService $scanService) {}

    /**
     * Scan unitaire (live) — permission inventory.scan.
     */
    public function store(StoreScanRequest $request): JsonResponse
    {
        $user = $request->user();
        $campaign = InventoryCampaign::findOrFail($request->validated('campaign_id'));

        abort_unless(Gate::forUser($user)->allows('scan', $campaign), 403);

        $data = $request->validated();
        $data['source'] = InventoryScan::SOURCE_LIVE;

        $result = $this->scanService->processScan($request->bearerToken(), $data, $user);

        return response()->json([
            'scan' => $result['scan'],
            'result' => $result['result'],
            'item' => $result['item'],
            'discrepancy' => $result['discrepancy'],
            'duplicate' => $result['duplicate'],
        ], $result['duplicate'] ? 200 : 201);
    }

    /**
     * Synchronisation hors ligne : batch de scans enregistrés
     * sur l'appareil. Idempotent via client_ref.
     */
    public function sync(SyncScansRequest $request): JsonResponse
    {
        $user = $request->user();
        $campaign = InventoryCampaign::findOrFail($request->validated('campaign_id'));

        abort_unless(Gate::forUser($user)->allows('scan', $campaign), 403);

        $processed = [];
        $skipped = 0;
        $errors = [];

        foreach ($request->validated('scans') as $index => $scanData) {
            try {
                // 'offline' par défaut ; le client peut déclarer 'live'
                // pour un scan saisi en ligne passé par la file outbox.
                $scanData['source'] = $scanData['source'] ?? InventoryScan::SOURCE_OFFLINE;
                $result = $this->scanService->processScan(
                    $request->bearerToken(),
                    $scanData + ['campaign_id' => $campaign->id],
                    $user
                );

                $processed[] = [
                    'client_ref' => $scanData['client_ref'] ?? null,
                    'scan_id' => $result['scan']->id,
                    'result' => $result['result'],
                    'duplicate' => $result['duplicate'],
                ];

                if ($result['duplicate']) {
                    $skipped++;
                }
            } catch (\Throwable $e) {
                // On continue les autres scans : un scan en échec
                // ne doit pas bloquer toute la synchronisation.
                $errors[] = [
                    'index' => $index,
                    'client_ref' => $scanData['client_ref'] ?? null,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'message' => 'Synchronisation terminée.',
            'processed' => count($processed),
            'duplicates' => $skipped,
            'errors' => count($errors),
            'details' => $processed,
            'failures' => $errors,
        ]);
    }

    /**
     * Historique des scans d'une campagne (ou global filtrable).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->hasPermission('inventory.view'), 403);

        $query = InventoryScan::with('campaign:id,name,region')->latest('scanned_at');

        // Responsable régional : limité à sa région
        if ($user->hasRole('responsable_regional') && $user->region) {
            $query->whereHas('campaign', fn ($q) => $q
                ->where('region', $user->region)
                ->orWhereNull('region'));
        }

        if ($request->filled('campaign_id')) {
            $query->where('campaign_id', $request->input('campaign_id'));
        }

        if ($request->filled('result')) {
            $query->where('result', $request->input('result'));
        }

        if ($request->filled('asset_uuid')) {
            $query->where('asset_uuid', $request->input('asset_uuid'));
        }

        if ($request->filled('scanned_by')) {
            $query->where('scanned_by', $request->input('scanned_by'));
        }

        if ($request->filled('from')) {
            $query->where('scanned_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->where('scanned_at', '<=', $request->input('to'));
        }

        return response()->json($query->paginate($request->integer('per_page', 50)));
    }

    public function show(Request $request, InventoryScan $scan): JsonResponse
    {
        abort_unless($request->user()->hasPermission('inventory.view'), 403);

        return response()->json(['scan' => $scan->load('campaign:id,name,region')]);
    }
}
