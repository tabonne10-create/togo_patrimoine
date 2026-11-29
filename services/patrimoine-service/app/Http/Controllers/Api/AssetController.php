<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Http\Requests\UploadDocumentRequest;
use App\Models\Asset;
use App\Models\AssetDocument;
use App\Models\AssetHistory;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AssetController extends Controller
{
    use AuthorizesRequests;

    /**
     * Liste paginée des biens avec filtres et recherche.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Asset::class);

        $assets = Asset::with(['category:id,name', 'location:id,name,region,type,latitude,longitude'])
            ->when($request->search, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%'])
                      ->orWhere('reference', 'ilike', "%{$search}%")
                      ->orWhere('serial_number', 'ilike', "%{$search}%");
                });
            })
            ->when($request->type, fn ($q) => $q->where('type', $request->type))
            ->when($request->category_id, fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->condition, fn ($q) => $q->where('condition', $request->condition))
            ->when($request->location_id, fn ($q) => $q->where('location_id', $request->location_id))
            ->when($request->region, fn ($q) => $q->whereHas('location', fn ($l) => $l->where('region', $request->region)))
            // Responsable régional : sa région est forcée côté serveur,
            // le paramètre ?region= ne peut pas l'élargir.
            ->when(
                ($u = $request->user()) && $u->hasRole('responsable_regional') && $u->region,
                fn ($q) => $q->where(fn ($w) => $w
                    ->whereHas('location', fn ($l) => $l->where('region', $u->region))
                    ->orWhereNull('location_id'))
            )
            ->when($request->boolean('non_localise'), fn ($q) => $q->whereNull('location_id')->where('status', '!=', Asset::STATUS_ARCHIVE))
            ->when($request->boolean('inventaire_retard'), function ($q) {
                $q->where(function ($w) {
                    $w->whereNull('last_inventory_at')
                      ->orWhere('last_inventory_at', '<', now()->subDays(365));
                });
            })
            ->when($request->responsible_user_uuid, fn ($q) => $q->where('responsible_user_uuid', $request->responsible_user_uuid))
            ->when($request->assigned_service, fn ($q) => $q->where('assigned_service', 'ilike', "%{$request->assigned_service}%"))
            ->orderBy('reference')
            ->paginate($request->integer('per_page', 15));

        return response()->json($assets);
    }

    /**
     * Crée un bien : référence auto + QR code + entrée d'historique.
     */
    public function store(StoreAssetRequest $request): JsonResponse
    {
        $this->authorize('create', Asset::class);

        $data = $request->validated();
        $data['reference'] = Asset::generateReference();
        $data['qr_code'] = null; // renseigné après création (besoin de l'uuid)

        $asset = Asset::create($data);
        $asset->qr_code = $asset->qrPayload();
        $asset->save();

        $this->recordHistory($asset, AssetHistory::EVENT_CREATION,
            "Bien {$asset->reference} créé.", null,
            $asset->only(['reference', 'name', 'type', 'status']), $request);

        return response()->json([
            'message' => 'Bien créé avec succès.',
            'asset' => $asset->load('category:id,name', 'location:id,name,region'),
        ], 201);
    }

    /**
     * Détail d'un bien : relations + documents + historique.
     */
    public function show(Request $request, Asset $asset): JsonResponse
    {
        $this->authorize('view', $asset);

        return response()->json([
            'asset' => $asset->load([
                'category',
                'location',
                'documents',
                'alerts' => fn ($q) => $q->latest()->limit(10),
                'history' => fn ($q) => $q->latest()->limit(50),
            ]),
        ]);
    }

    /**
     * Met à jour un bien en traçant les champs modifiés.
     */
    public function update(UpdateAssetRequest $request, Asset $asset): JsonResponse
    {
        $this->authorize('update', $asset);

        $oldValues = $asset->only(array_keys($request->validated()));
        $asset->update($request->validated());

        $newValues = $asset->fresh()->only(array_keys($request->validated()));
        $changes = collect($newValues)->filter(fn ($v, $k) => ($oldValues[$k] ?? null) != $v)->toArray();

        if (! empty($changes)) {
            $this->recordHistory($asset, AssetHistory::EVENT_MODIFICATION,
                'Fiche bien mise à jour.', $oldValues, $newValues, $request);
        }

        return response()->json([
            'message' => 'Bien mis à jour avec succès.',
            'asset' => $asset->fresh()->load('category:id,name', 'location:id,name,region'),
        ]);
    }

    /**
     * Archive un bien (soft delete métier : status = archive).
     */
    public function destroy(Request $request, Asset $asset): JsonResponse
    {
        $this->authorize('delete', $asset);

        $asset->update(['status' => Asset::STATUS_ARCHIVE]);

        $this->recordHistory($asset, AssetHistory::EVENT_MODIFICATION,
            'Bien archivé.', ['status' => 'actif'], ['status' => Asset::STATUS_ARCHIVE], $request);

        return response()->json(['message' => 'Bien archivé avec succès.']);
    }

    /**
     * Affecte un bien à un service et/ou un responsable de garde.
     */
    public function assign(Request $request, Asset $asset): JsonResponse
    {
        $this->authorize('assign', $asset);

        $data = $request->validate([
            'assigned_service' => ['nullable', 'string', 'max:150'],
            'responsible_user_uuid' => ['nullable', 'uuid'],
            'responsible_name' => ['nullable', 'string', 'max:150'],
        ]);

        $old = $asset->only(['assigned_service', 'responsible_user_uuid', 'responsible_name']);
        $asset->update($data);

        $this->recordHistory($asset, AssetHistory::EVENT_AFFECTATION,
            'Affectation du bien mise à jour.', $old, $data, $request);

        return response()->json([
            'message' => 'Affectation enregistrée.',
            'asset' => $asset->fresh(),
        ]);
    }

    /**
     * Transfère un bien vers une autre localisation (avec GPS optionnel).
     */
    public function transfer(Request $request, Asset $asset): JsonResponse
    {
        $this->authorize('update', $asset);

        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $asset->only(['location_id', 'latitude', 'longitude']);
        $asset->update([
            'location_id' => $data['location_id'],
            'latitude' => $data['latitude'] ?? $asset->latitude,
            'longitude' => $data['longitude'] ?? $asset->longitude,
        ]);

        $this->recordHistory($asset, AssetHistory::EVENT_TRANSFERT,
            $data['reason'] ?? 'Transfert du bien.', $old,
            $asset->only(['location_id', 'latitude', 'longitude']), $request);

        return response()->json([
            'message' => 'Transfert enregistré.',
            'asset' => $asset->fresh()->load('location:id,name,region'),
        ]);
    }

    /**
     * Met à jour la position GPS d'un bien (mode terrain).
     */
    public function updatePosition(Request $request, Asset $asset): JsonResponse
    {
        $this->authorize('update', $asset);

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        $old = $asset->only(['latitude', 'longitude']);
        $asset->update([
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
        ]);

        $this->recordHistory($asset, AssetHistory::EVENT_LOCALISATION,
            'Position GPS enregistrée (précision : '.($data['accuracy'] ?? '?').' m).',
            $old, ['latitude' => $data['latitude'], 'longitude' => $data['longitude']], $request);

        return response()->json([
            'message' => 'Position enregistrée.',
            'asset' => $asset->fresh()->only(['id', 'reference', 'latitude', 'longitude']),
        ]);
    }

    /**
     * Recherche un bien par QR code ou référence (scan terrain).
     */
    public function lookup(Request $request, string $code): JsonResponse
    {
        $this->authorize('viewAny', Asset::class);

        $asset = Asset::where('qr_code', $code)
            ->orWhere('reference', $code)
            ->orWhere('serial_number', $code)
            ->with(['category:id,name', 'location:id,name,region', 'documents'])
            ->first();

        if (! $asset) {
            return response()->json(['message' => 'Aucun bien trouvé pour ce code.'], 404);
        }

        // Responsable régional : un bien hors de sa région est introuvable.
        $u = $request->user();
        if ($u && $u->hasRole('responsable_regional') && $u->region
            && $asset->location !== null && $asset->location->region !== $u->region) {
            return response()->json(['message' => 'Aucun bien trouvé pour ce code.'], 404);
        }

        return response()->json(['asset' => $asset]);
    }

    /**
     * Génère et retourne le QR code SVG du bien.
     */
    public function qrcode(Request $request, Asset $asset)
    {
        $this->authorize('view', $asset);

        // Le QR code contient le payload + l'URL de consultation
        $payload = $asset->qrPayload();

        $svg = QrCode::format('svg')
            ->size(300)
            ->margin(1)
            ->generate($payload);

        return response($svg, 200, ['Content-Type' => 'image/svg+xml']);
    }

    /**
     * Téléverse un document/photo pour un bien.
     */
    public function storeDocument(UploadDocumentRequest $request, Asset $asset): JsonResponse
    {
        $this->authorize('update', $asset);

        $file = $request->file('file');
        $type = $request->input('type', AssetDocument::TYPE_AUTRE);

        $path = $file->store("assets/{$asset->id}", 'local');

        $document = AssetDocument::create([
            'asset_id' => $asset->id,
            'type' => $type,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()?->id,
            'uploaded_by_name' => $request->user()?->fullName(),
        ]);

        $this->recordHistory($asset, AssetHistory::EVENT_DOCUMENT,
            "Document « {$document->original_name} » ajouté.", null,
            ['type' => $type, 'file' => $document->original_name], $request);

        return response()->json([
            'message' => 'Document téléversé avec succès.',
            'document' => $document,
        ], 201);
    }

    /**
     * Supprime un document d'un bien.
     */
    public function destroyDocument(Request $request, Asset $asset, AssetDocument $document): JsonResponse
    {
        abort_if($document->asset_id !== $asset->id, 404);
        $this->authorize('update', $asset);

        Storage::disk('local')->delete($document->file_path);

        $this->recordHistory($asset, AssetHistory::EVENT_DOCUMENT,
            "Document « {$document->original_name} » supprimé.",
            ['file' => $document->original_name], null, $request);

        $document->delete();

        return response()->json(['message' => 'Document supprimé.']);
    }

    /**
     * Enregistre une entrée dans l'historique du bien.
     */
    private function recordHistory(
        Asset $asset,
        string $eventType,
        ?string $description,
        ?array $oldValues,
        ?array $newValues,
        Request $request
    ): void {
        AssetHistory::create([
            'asset_id' => $asset->id,
            'event_type' => $eventType,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'performed_by' => $request->user()?->id,
            'performed_by_name' => $request->user()?->fullName(),
            'ip_address' => $request->ip(),
        ]);
    }
}
