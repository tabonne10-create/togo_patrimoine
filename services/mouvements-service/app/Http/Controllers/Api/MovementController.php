<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Movement;
use App\Services\MovementWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Consultation et cycle de validation des mouvements.
 * L'historique complet d'un bien = ses mouvements (filtre asset_uuid).
 */
class MovementController extends Controller
{
    public function __construct(private MovementWorkflow $workflow) {}

    /**
     * Liste paginée des mouvements, filtrable.
     * GET /movements?asset_uuid=&type=&status=&service=&region=&from=&to=
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Movement::class);

        $query = Movement::with(['type:id,code,label', 'assignment', 'repair', 'writeOff'])
            ->latest('movement_date');

        // Filtrage par région pour le responsable régional
        $user = $request->user();
        if ($user?->hasRole('responsable_regional') && $user->region) {
            $query->where('region', $user->region);
        } elseif ($request->filled('region')) {
            $query->where('region', $request->query('region'));
        }

        $query
            ->when($request->filled('asset_uuid'), fn ($q) => $q->where('asset_uuid', $request->query('asset_uuid')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('type'), fn ($q) => $q->whereHas('type', fn ($t) => $t->where('code', $request->query('type'))))
            ->when($request->filled('service'), fn ($q) => $q->where(fn ($w) => $w
                ->where('origin_service', 'like', '%'.$request->query('service').'%')
                ->orWhere('destination_service', 'like', '%'.$request->query('service').'%')))
            ->when($request->filled('from'), fn ($q) => $q->where('movement_date', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('movement_date', '<=', $request->query('to')))
            ->when($request->filled('search'), fn ($q) => $q->where('motif', 'like', '%'.$request->query('search').'%'));

        return response()->json($query->paginate(min((int) $request->query('per_page', 15), 100)));
    }

    /**
     * Détail d'un mouvement avec ses informations complémentaires.
     */
    public function show(Request $request, Movement $movement): JsonResponse
    {
        Gate::authorize('view', $movement);

        return response()->json([
            'movement' => $movement->load(['type', 'assignment', 'repair', 'writeOff']),
        ]);
    }

    /**
     * Historique complet des mouvements d'un bien.
     * GET /assets/{assetUuid}/movements
     */
    public function forAsset(Request $request, string $assetUuid): JsonResponse
    {
        Gate::authorize('viewAny', Movement::class);

        $movements = Movement::with(['type:id,code,label', 'assignment', 'repair', 'writeOff'])
            ->where('asset_uuid', $assetUuid)
            ->orderBy('movement_date')
            ->get();

        return response()->json(['asset_uuid' => $assetUuid, 'movements' => $movements]);
    }

    /**
     * Valide un mouvement en attente (comptable / admin).
     */
    public function validate(Request $request, Movement $movement): JsonResponse
    {
        Gate::authorize('validateMovement', Movement::class);

        $movement = $this->workflow->validateMovement($request, $movement);

        return response()->json([
            'message' => 'Mouvement validé avec succès.',
            'movement' => $movement,
        ]);
    }

    /**
     * Rejette un mouvement en attente.
     */
    public function reject(Request $request, Movement $movement): JsonResponse
    {
        Gate::authorize('validateMovement', Movement::class);

        $movement = $this->workflow->rejectMovement($request, $movement);

        return response()->json([
            'message' => 'Mouvement rejeté.',
            'movement' => $movement,
        ]);
    }

    /**
     * Confirme l'arrivée du bien sur site (affectation/transfert).
     */
    public function confirm(Request $request, Movement $movement): JsonResponse
    {
        Gate::authorize('confirm', $movement);

        $movement = $this->workflow->confirmArrival($request, $movement);

        return response()->json([
            'message' => 'Arrivée du bien confirmée.',
            'movement' => $movement,
        ]);
    }
}
