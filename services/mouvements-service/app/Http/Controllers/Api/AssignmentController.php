<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssignmentRequest;
use App\Models\MovementType;
use App\Services\MovementWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Affectations et transferts de biens entre services.
 */
class AssignmentController extends Controller
{
    public function __construct(private MovementWorkflow $workflow) {}

    /**
     * POST /assignments — affectation d'un bien à un service.
     */
    public function store(StoreAssignmentRequest $request): JsonResponse
    {
        $movement = $this->workflow->createAssignment($request, MovementType::AFFECTATION);

        return response()->json([
            'message' => 'Affectation créée et en attente de validation.',
            'movement' => $movement,
        ], 201);
    }

    /**
     * POST /transfers — transfert d'un bien entre services.
     */
    public function storeTransfer(StoreAssignmentRequest $request): JsonResponse
    {
        $movement = $this->workflow->createAssignment($request, MovementType::TRANSFERT);

        return response()->json([
            'message' => 'Transfert créé et en attente de validation.',
            'movement' => $movement,
        ], 201);
    }
}
