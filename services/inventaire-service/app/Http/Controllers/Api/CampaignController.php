<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCampaignRequest;
use App\Http\Requests\StoreCampaignItemRequest;
use App\Http\Requests\UpdateCampaignRequest;
use App\Models\InventoryCampaign;
use App\Models\InventoryDiscrepancy;
use App\Models\InventoryItem;
use App\Policies\CampaignPolicy;
use App\Services\AssetClient;
use App\Services\ScanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CampaignController extends Controller
{
    public function __construct(
        private AssetClient $assets,
        private ScanService $scanService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(Gate::forUser($user)->allows('viewAny', InventoryCampaign::class), 403);

        $query = InventoryCampaign::withCount('items')
            ->withCount([
                'items as present_count' => fn ($q) => $q->where('status', InventoryItem::STATUS_PRESENT),
                'items as absent_count' => fn ($q) => $q->where('status', InventoryItem::STATUS_ABSENT),
            ])
            ->latest();

        // Responsable régional : filtrage par région
        if ($user->hasRole('responsable_regional') && $user->region) {
            $query->where(fn ($q) => $q->where('region', $user->region)->orWhereNull('region'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('region')) {
            $query->where('region', $request->input('region'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('name', 'ilike', "%{$search}%");
        }

        return response()->json($query->paginate($request->integer('per_page', 15)));
    }

    public function store(StoreCampaignRequest $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(Gate::forUser($user)->allows('create', InventoryCampaign::class), 403);

        $campaign = InventoryCampaign::create([
            ...$request->validated(),
            'status' => InventoryCampaign::STATUS_BROUILLON,
            'created_by' => $user->id,
            'created_by_name' => $user->fullName(),
        ]);

        return response()->json([
            'message' => 'Campagne créée.',
            'campaign' => $campaign,
        ], 201);
    }

    public function show(Request $request, InventoryCampaign $campaign): JsonResponse
    {
        abort_unless(
            Gate::forUser($request->user())->allows('view', $campaign),
            403
        );

        $campaign->loadCount([
            'items',
            'items as present_count' => fn ($q) => $q->where('status', InventoryItem::STATUS_PRESENT),
            'items as absent_count' => fn ($q) => $q->where('status', InventoryItem::STATUS_ABSENT),
            'items as pending_count' => fn ($q) => $q->where('status', InventoryItem::STATUS_EN_ATTENTE),
            'discrepancies',
            'discrepancies as open_discrepancies' => fn ($q) => $q->where('status', InventoryDiscrepancy::STATUS_OUVERT),
        ]);

        return response()->json(['campaign' => $campaign]);
    }

    public function update(UpdateCampaignRequest $request, InventoryCampaign $campaign): JsonResponse
    {
        abort_unless(
            Gate::forUser($request->user())->allows('update', $campaign),
            403
        );

        $campaign->update($request->validated());

        return response()->json(['message' => 'Campagne mise à jour.', 'campaign' => $campaign->fresh()]);
    }

    public function destroy(Request $request, InventoryCampaign $campaign): JsonResponse
    {
        // Suppression uniquement en brouillon
        abort_unless($campaign->status === InventoryCampaign::STATUS_BROUILLON, 422);
        abort_unless(
            Gate::forUser($request->user())->allows('update', $campaign),
            403
        );

        $campaign->delete();

        return response()->json(['message' => 'Campagne supprimée.']);
    }

    /**
     * Ajoute un bien à la campagne (brouillon uniquement).
     * Le bien est vérifié auprès du patrimoine-service.
     */
    public function storeItem(StoreCampaignItemRequest $request, InventoryCampaign $campaign): JsonResponse
    {
        $user = $request->user();

        abort_unless(Gate::forUser($user)->allows('manageItems', $campaign), 403);

        $assetUuid = $request->validated('asset_uuid');

        // Vérification auprès du patrimoine-service
        $lookup = $this->assets->exists($request->bearerToken(), $assetUuid);

        if ($lookup['status'] === 'not_found') {
            return response()->json([
                'message' => 'Bien introuvable dans le patrimoine-service.',
            ], 422);
        }

        if ($lookup['status'] === 'unavailable') {
            return response()->json([
                'message' => 'Patrimoine-service injoignable, impossible de vérifier le bien.',
            ], 503);
        }

        $asset = $lookup['asset'];

        // Doublon dans la campagne
        $exists = InventoryItem::where('campaign_id', $campaign->id)
            ->where('asset_uuid', $assetUuid)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Ce bien est déjà inclus dans la campagne.',
            ], 422);
        }

        $item = InventoryItem::create([
            'campaign_id' => $campaign->id,
            'asset_uuid' => $assetUuid,
            'asset_reference' => $asset['reference'] ?? null,
            'asset_name' => $asset['name'] ?? null,
            'expected_service' => $request->validated('expected_service'),
            'notes' => $request->validated('notes'),
            'status' => InventoryItem::STATUS_EN_ATTENTE,
        ]);

        return response()->json([
            'message' => 'Bien ajouté à la campagne.',
            'item' => $item,
        ], 201);
    }

    public function destroyItem(Request $request, InventoryCampaign $campaign, InventoryItem $item): JsonResponse
    {
        abort_unless($item->campaign_id === $campaign->id, 404);
        abort_unless(
            Gate::forUser($request->user())->allows('manageItems', $campaign),
            403
        );

        $item->delete();

        return response()->json(['message' => 'Bien retiré de la campagne.']);
    }

    public function start(Request $request, InventoryCampaign $campaign): JsonResponse
    {
        abort_unless(
            Gate::forUser($request->user())->allows('start', $campaign),
            403
        );

        $campaign->update([
            'status' => InventoryCampaign::STATUS_EN_COURS,
            'start_date' => $campaign->start_date ?? now()->toDateString(),
        ]);

        return response()->json([
            'message' => 'Campagne démarrée.',
            'campaign' => $campaign->fresh(),
        ]);
    }

    /**
     * Clôture la campagne : génère les écarts « manquant » pour
     * les biens non scannés.
     */
    public function close(Request $request, InventoryCampaign $campaign): JsonResponse
    {
        abort_unless(
            Gate::forUser($request->user())->allows('close', $campaign),
            403
        );

        $campaign = $this->scanService->closeCampaign($campaign, $request->user());

        return response()->json([
            'message' => 'Campagne clôturée. Écarts générés pour les biens non trouvés.',
            'campaign' => $campaign,
        ]);
    }

    /**
     * Valide une campagne terminée (inventory.validate).
     */
    public function validateCampaign(Request $request, InventoryCampaign $campaign): JsonResponse
    {
        abort_unless(
            Gate::forUser($request->user())->allows('validateCampaign', $campaign),
            403
        );

        $campaign = $this->scanService->validateCampaign($campaign, $request->user());

        return response()->json([
            'message' => 'Campagne validée et clôturée définitivement.',
            'campaign' => $campaign,
        ]);
    }

    /**
     * Liste des biens de la campagne avec leur statut d'inventaire.
     */
    public function items(Request $request, InventoryCampaign $campaign): JsonResponse
    {
        abort_unless(
            Gate::forUser($request->user())->allows('view', $campaign),
            403
        );

        $query = InventoryItem::where('campaign_id', $campaign->id)->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(fn ($q) => $q
                ->where('asset_reference', 'ilike', "%{$search}%")
                ->orWhere('asset_name', 'ilike', "%{$search}%")
                ->orWhere('expected_service', 'ilike', "%{$search}%"));
        }

        return response()->json($query->paginate($request->integer('per_page', 50)));
    }
}
