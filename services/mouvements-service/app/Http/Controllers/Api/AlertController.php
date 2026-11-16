<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MovementAlert;
use App\Services\MovementAlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Alertes patrimoniales liées aux mouvements.
 */
class AlertController extends Controller
{
    public function __construct(private MovementAlertService $alerts) {}

    /**
     * GET /alerts?resolved=0&type=
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', \App\Models\Movement::class);

        $query = MovementAlert::with('movement.type:id,code,label')->latest('detected_at');

        $query->when($request->query('resolved') === '1',
            fn ($q) => $q->where('is_resolved', true))
            ->when($request->query('resolved') !== '1',
                fn ($q) => $q->where('is_resolved', false))
            ->when($request->filled('type'),
                fn ($q) => $q->where('type', $request->query('type')))
            ->when($request->filled('asset_uuid'),
                fn ($q) => $q->where('asset_uuid', $request->query('asset_uuid')));

        return response()->json($query->paginate(min((int) $request->query('per_page', 15), 100)));
    }

    /**
     * GET /alerts/stats — compteurs par type et sévérité.
     */
    public function stats(): JsonResponse
    {
        Gate::authorize('viewAny', \App\Models\Movement::class);

        $unresolved = MovementAlert::unresolved();

        return response()->json([
            'by_type' => (clone $unresolved)->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type'),
            'by_severity' => (clone $unresolved)->selectRaw('severity, COUNT(*) as total')->groupBy('severity')->pluck('total', 'severity'),
            'total_unresolved' => $unresolved->count(),
        ]);
    }

    /**
     * POST /alerts/scan — lance la détection des anomalies.
     */
    public function scan(): JsonResponse
    {
        Gate::authorize('create', \App\Models\Movement::class);

        $result = $this->alerts->scan();

        return response()->json([
            'message' => "Scan terminé : {$result['created']} nouvelle(s) alerte(s), {$result['resolved']} résolue(s).",
            'result' => $result,
        ]);
    }

    /**
     * POST /alerts/{alert}/resolve — résolution manuelle.
     */
    public function resolve(Request $request, MovementAlert $alert): JsonResponse
    {
        Gate::authorize('create', \App\Models\Movement::class);

        if (! $alert->is_resolved) {
            $alert->resolve($request->user()?->id);
        }

        return response()->json(['message' => 'Alerte résolue.', 'alert' => $alert->fresh()]);
    }
}
