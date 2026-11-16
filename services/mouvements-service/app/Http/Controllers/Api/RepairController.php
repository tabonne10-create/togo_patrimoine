<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteRepairRequest;
use App\Http\Requests\StoreRepairRequest;
use App\Models\Repair;
use App\Services\MovementWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Déclaration de pannes et retours après réparation.
 */
class RepairController extends Controller
{
    public function __construct(private MovementWorkflow $workflow) {}

    /**
     * POST /repairs — déclare une panne sur un bien.
     */
    public function store(StoreRepairRequest $request): JsonResponse
    {
        $movement = $this->workflow->declareBreakdown($request);

        return response()->json([
            'message' => 'Panne déclarée et en attente de validation.',
            'movement' => $movement,
        ], 201);
    }

    /**
     * POST /repairs/{repair}/complete — retour du bien après réparation.
     * La réparation doit avoir été validée au préalable.
     */
    public function complete(CompleteRepairRequest $request, Repair $repair): JsonResponse
    {
        $movement = $this->workflow->completeRepair($request, $repair);

        return response()->json([
            'message' => 'Retour après réparation enregistré.',
            'movement' => $movement->load('type'),
            'repair' => $repair->fresh(),
        ], 201);
    }

    /**
     * GET /repairs?asset_uuid= — liste des réparations (filtrable).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Repair::with('movement.type:id,code,label')->latest('reported_at');

        $query->when($request->filled('asset_uuid'),
            fn ($q) => $q->where('asset_uuid', $request->query('asset_uuid')));
        $query->when($request->query('open') === '1',
            fn ($q) => $q->whereNull('returned_at'));

        return response()->json($query->paginate(min((int) $request->query('per_page', 15), 100)));
    }
}
