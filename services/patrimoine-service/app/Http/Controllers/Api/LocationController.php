<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Models\Location;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    use AuthorizesRequests;

    /**
     * Liste des localisations (régions, villes, communes, sites).
     * Filtres : ?region=, ?type=, ?search=
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Location::class);

        $locations = Location::query()
            ->when($request->region, fn ($q) => $q->where('region', $request->region))
            ->when($request->type, fn ($q) => $q->where('type', $request->type))
            ->when($request->search, function ($q, $s) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($s).'%'])
                  ->orWhere('commune', 'ilike', "%{$s}%");
            })
            ->when(! $request->boolean('with_inactive'), fn ($q) => $q->where('is_active', true))
            ->orderBy('region')->orderBy('name')
            ->paginate($request->integer('per_page', 50));

        return response()->json($locations);
    }

    /**
     * Les 5 régions du Togo (pour les formulaires et la carte).
     */
    public function regions(): JsonResponse
    {
        return response()->json([
            'regions' => collect(Location::REGIONS)->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
            ])->values(),
        ]);
    }

    public function show(Location $location): JsonResponse
    {
        $this->authorize('viewAny', Location::class);

        return response()->json([
            'location' => $location->loadCount('assets'),
        ]);
    }

    public function store(StoreLocationRequest $request): JsonResponse
    {
        $this->authorize('create', Location::class);

        $location = Location::create($request->validated());

        return response()->json([
            'message' => 'Localisation créée avec succès.',
            'location' => $location,
        ], 201);
    }

    public function update(Request $request, Location $location): JsonResponse
    {
        $this->authorize('update', $location);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'type' => ['sometimes', Rule::in([
                Location::TYPE_REGION, Location::TYPE_VILLE,
                Location::TYPE_COMMUNE, Location::TYPE_SITE,
            ])],
            'region' => ['nullable', Rule::in(array_keys(Location::REGIONS))],
            'prefecture' => ['nullable', 'string', 'max:100'],
            'commune' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $location->update($data);

        return response()->json([
            'message' => 'Localisation mise à jour.',
            'location' => $location->fresh(),
        ]);
    }

    public function destroy(Request $request, Location $location): JsonResponse
    {
        $this->authorize('delete', $location);

        if ($location->assets()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer : des biens sont localisés ici.',
            ], 422);
        }

        $location->delete();

        return response()->json(['message' => 'Localisation supprimée.']);
    }
}
