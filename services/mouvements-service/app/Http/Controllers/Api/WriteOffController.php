<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWriteOffRequest;
use App\Services\MovementWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Models\Movement;

/**
 * Sorties du patrimoine : réforme, cession, destruction, perte, sortie définitive.
 */
class WriteOffController extends Controller
{
    public function __construct(private MovementWorkflow $workflow) {}

    /**
     * POST /write-offs — acte une sortie du patrimoine (en attente de validation).
     */
    public function store(StoreWriteOffRequest $request): JsonResponse
    {
        Gate::authorize('create', Movement::class);

        $movement = $this->workflow->createWriteOff($request);

        return response()->json([
            'message' => 'Sortie du patrimoine créée et en attente de validation.',
            'movement' => $movement,
        ], 201);
    }
}
