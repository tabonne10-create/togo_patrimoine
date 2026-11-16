<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssetAlert;
use App\Services\AssetAlertService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private AssetAlertService $alertService) {}

    /**
     * Liste des alertes patrimoniales (filtrable par type, sévérité, résolues).
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AssetAlert::class);

        $alerts = AssetAlert::with('asset:id,reference,name,status,location_id')
            ->when($request->type, fn ($q) => $q->where('type', $request->type))
            ->when($request->severity, fn ($q) => $q->where('severity', $request->severity))
            ->when($request->has('resolved'), fn ($q) => $q->where('is_resolved', $request->boolean('resolved')))
            ->latest('detected_at')
            ->paginate($request->integer('per_page', 20));

        return response()->json($alerts);
    }

    /**
     * Lance une détection complète des alertes (scan de tous les biens).
     */
    public function scan(Request $request): JsonResponse
    {
        $this->authorize('manage', AssetAlert::class);

        $result = $this->alertService->scan();

        return response()->json([
            'message' => "Scan terminé : {$result['created']} nouvelle(s) alerte(s), {$result['resolved']} résolue(s).",
            'result' => $result,
        ]);
    }

    /**
     * Statistiques des alertes pour le tableau de bord.
     */
    public function stats(): JsonResponse
    {
        $this->authorize('viewAny', AssetAlert::class);

        return response()->json([
            'by_type' => AssetAlert::selectRaw('type, count(*) as total')
                ->where('is_resolved', false)
                ->groupBy('type')
                ->pluck('total', 'type'),
            'by_severity' => AssetAlert::selectRaw('severity, count(*) as total')
                ->where('is_resolved', false)
                ->groupBy('severity')
                ->pluck('total', 'severity'),
            'total_unresolved' => AssetAlert::where('is_resolved', false)->count(),
        ]);
    }

    /**
     * Marque une alerte comme résolue.
     */
    public function resolve(Request $request, AssetAlert $alert): JsonResponse
    {
        $this->authorize('update', $alert);

        $alert->resolve($request->user()?->id, $request->user()?->fullName());

        return response()->json(['message' => 'Alerte résolue.']);
    }
}
