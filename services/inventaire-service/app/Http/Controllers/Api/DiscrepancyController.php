<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDiscrepancyRequest;
use App\Models\InventoryCampaign;
use App\Models\InventoryDiscrepancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DiscrepancyController extends Controller
{
    /**
     * Liste des écarts (filtrable par campagne, type, statut).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->hasPermission('inventory.view'), 403);

        $query = InventoryDiscrepancy::with('campaign:id,name,region')->latest();

        if ($user->hasRole('responsable_regional') && $user->region) {
            $query->whereHas('campaign', fn ($q) => $q
                ->where('region', $user->region)
                ->orWhereNull('region'));
        }

        foreach (['campaign_id', 'type', 'status', 'asset_uuid'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        return response()->json($query->paginate($request->integer('per_page', 50)));
    }

    /**
     * Signalement manuel d'un écart (inventory.scan / inventory.manage).
     */
    public function store(StoreDiscrepancyRequest $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user->hasPermission('inventory.scan') || $user->hasPermission('inventory.manage'),
            403
        );

        $campaign = InventoryCampaign::findOrFail($request->validated('campaign_id'));

        abort_unless($campaign->isOpen() || $campaign->status === InventoryCampaign::STATUS_CLOTUREE, 422);

        $type = $request->validated('type');
        abort_unless(
            in_array($type, InventoryDiscrepancy::TYPES, true),
            422,
            'Type d\'écart invalide : '.implode(', ', InventoryDiscrepancy::TYPES)
        );

        // Idempotence hors ligne : client_ref déjà synchronisé → doublon.
        $clientRef = $request->validated('client_ref');
        if ($clientRef) {
            $existing = InventoryDiscrepancy::where('client_ref', $clientRef)->first();
            if ($existing) {
                return response()->json([
                    'message' => 'Écart déjà synchronisé.',
                    'duplicate' => true,
                    'discrepancy' => $existing,
                ], 200);
            }
        }

        try {
            $discrepancy = InventoryDiscrepancy::create([
                'client_ref' => $clientRef,
                'campaign_id' => $campaign->id,
                'asset_uuid' => $request->validated('asset_uuid'),
                'type' => $type,
                'description' => $request->validated('description'),
                'status' => InventoryDiscrepancy::STATUS_OUVERT,
                'reported_by' => $user->id,
                'reported_by_name' => $user->fullName(),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // Course rare : la contrainte unique a bloqué l'insert.
            if ($clientRef && $this->isUniqueViolation($e)) {
                return response()->json([
                    'message' => 'Écart déjà synchronisé.',
                    'duplicate' => true,
                    'discrepancy' => InventoryDiscrepancy::where('client_ref', $clientRef)->first(),
                ], 200);
            }
            throw $e;
        }

        return response()->json([
            'message' => 'Écart signalé.',
            'duplicate' => false,
            'discrepancy' => $discrepancy,
        ], 201);
    }

    public function show(Request $request, InventoryDiscrepancy $discrepancy): JsonResponse
    {
        abort_unless($request->user()->hasPermission('inventory.view'), 403);

        return response()->json([
            'discrepancy' => $discrepancy->load('campaign:id,name,region'),
        ]);
    }

    /**
     * Met à jour le statut d'un écart (en_cours, resolu, clos).
     * inventory.manage requis pour résoudre/clore.
     */
    public function updateStatus(Request $request, InventoryDiscrepancy $discrepancy): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->hasPermission('inventory.view'), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(['en_cours', 'resolu', 'clos'])],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'status.required' => 'Le statut est obligatoire.',
            'status.in' => 'Statut invalide : en_cours, resolu ou clos.',
        ]);

        // Résolution/clôture réservée à inventory.manage
        if (in_array($data['status'], ['resolu', 'clos'], true)) {
            abort_unless($user->hasPermission('inventory.manage'), 403);
        }

        $discrepancy->update([
            'status' => $data['status'],
            'resolution_notes' => $data['resolution_notes'] ?? $discrepancy->resolution_notes,
            'resolved_by' => in_array($data['status'], ['resolu', 'clos'], true) ? $user->id : $discrepancy->resolved_by,
            'resolved_by_name' => in_array($data['status'], ['resolu', 'clos'], true) ? $user->fullName() : $discrepancy->resolved_by_name,
            'resolved_at' => in_array($data['status'], ['resolu', 'clos'], true) ? now() : $discrepancy->resolved_at,
        ]);

        return response()->json([
            'message' => 'Écart mis à jour.',
            'discrepancy' => $discrepancy->fresh(),
        ]);
    }

    /**
     * Statistiques des écarts (par type / statut) — utile pour
     * les tableaux de bord.
     */
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->hasPermission('inventory.view'), 403);

        $base = InventoryDiscrepancy::query();

        if ($user->hasRole('responsable_regional') && $user->region) {
            $base->whereHas('campaign', fn ($q) => $q
                ->where('region', $user->region)
                ->orWhereNull('region'));
        }

        return response()->json([
            'by_type' => (clone $base)->selectRaw('type, count(*) as total')
                ->groupBy('type')->pluck('total', 'type'),
            'by_status' => (clone $base)->selectRaw('status, count(*) as total')
                ->groupBy('status')->pluck('total', 'status'),
            'open_total' => (clone $base)->where('status', InventoryDiscrepancy::STATUS_OUVERT)->count(),
        ]);
    }

    /**
     * Violation d'unicité PostgreSQL (23505) — utilisée pour
     * distinguer un doublon client_ref d'une vraie erreur SQL.
     */
    private function isUniqueViolation(\Illuminate\Database\QueryException $e): bool
    {
        return ($e->errorInfo[1] ?? null) === '23505'
            || $e->getCode() === '23505'
            || str_contains($e->getMessage(), 'duplicate key');
    }
}
