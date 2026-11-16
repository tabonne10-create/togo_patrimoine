<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\UpdateDocumentRequest;
use App\Models\Document;
use App\Models\DocumentAccess;
use App\Services\AssetClient;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(
        private DocumentService $files,
        private AssetClient $assets,
    ) {}

    /**
     * Liste des documents (filtres : asset, type, statut, expiration, recherche).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(Gate::forUser($user)->allows('viewAny', Document::class), 403);

        $query = Document::latest();

        // Responsable régional : limité à sa région
        if ($user->hasRole('responsable_regional') && $user->region) {
            $query->where(fn ($q) => $q->where('region', $user->region)->orWhereNull('region'));
        }

        foreach (['asset_uuid', 'reference_uuid', 'type', 'status', 'uploaded_by'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        if ($request->filled('reference_type')) {
            $query->where('reference_type', $request->input('reference_type'));
        }

        if ($request->boolean('expiring')) {
            $query->whereNotNull('expires_at')
                ->where('expires_at', '>=', now()->toDateString())
                ->where('expires_at', '<=', now()->addDays(30)->toDateString());
        }

        if ($request->boolean('expired')) {
            $query->where('expires_at', '<', now()->toDateString());
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(fn ($q) => $q
                ->where('title', 'ilike', "%{$search}%")
                ->orWhere('original_name', 'ilike', "%{$search}%")
                ->orWhere('asset_reference', 'ilike', "%{$search}%")
                ->orWhere('asset_name', 'ilike', "%{$search}%"));
        }

        return response()->json($query->paginate($request->integer('per_page', 20)));
    }

    /**
     * Upload : multipart (file) ou base64 (file_base64 + filename).
     * Si asset_uuid fourni, le bien est vérifié auprès du patrimoine-service.
     */
    public function store(StoreDocumentRequest $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(Gate::forUser($user)->allows('create', Document::class), 403);

        $data = $request->validated();

        // Vérification du bien auprès du patrimoine-service
        $asset = null;
        if (! empty($data['asset_uuid'])) {
            $lookup = $this->assets->get($request->bearerToken(), $data['asset_uuid']);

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
        }

        // Référence générique : si pas de asset_uuid mais reference_type=asset,
        // on utilise reference_uuid comme asset_uuid
        if (empty($data['asset_uuid']) && ($data['reference_type'] ?? null) === 'asset' && ! empty($data['reference_uuid'])) {
            $lookup = $this->assets->get($request->bearerToken(), $data['reference_uuid']);
            if ($lookup['status'] === 'ok') {
                $asset = $lookup['asset'];
                $data['asset_uuid'] = $data['reference_uuid'];
            }
        }

        // Stockage du fichier
        if ($request->hasFile('file')) {
            $stored = $this->files->storeFile($request->file('file'));
        } else {
            $stored = $this->files->storeBase64($data['file_base64'], $data['filename']);
        }

        $document = Document::create([
            'title' => $data['title'],
            'type' => $data['type'],
            'description' => $data['description'] ?? null,
            'asset_uuid' => $data['asset_uuid'] ?? null,
            'asset_reference' => $asset['reference'] ?? null,
            'asset_name' => $asset['name'] ?? null,
            'region' => $asset['region'] ?? null,
            'reference_type' => $data['reference_type'] ?? ($data['asset_uuid'] ? 'asset' : null),
            'reference_uuid' => $data['reference_uuid'] ?? $data['asset_uuid'] ?? null,
            'file_path' => $stored['path'],
            'original_name' => $stored['name'],
            'mime_type' => $stored['mime'],
            'size' => $stored['size'],
            'checksum' => $stored['checksum'],
            'uploaded_by' => $user->id,
            'uploaded_by_name' => $user->fullName(),
            'status' => Document::STATUS_ACTIF,
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        return response()->json([
            'message' => 'Document téléversé.',
            'document' => $document,
        ], 201);
    }

    public function show(Request $request, Document $document): JsonResponse
    {
        abort_unless(
            Gate::forUser($request->user())->allows('view', $document),
            403
        );

        // Journalise la consultation (métadonnées uniquement)
        $this->files->logAccess(
            $document, $request->user(), DocumentAccess::ACTION_VIEW, $request->ip()
        );

        return response()->json(['document' => $document]);
    }

    /**
     * Téléchargement du fichier — accès journalisé.
     */
    public function download(Request $request, Document $document): StreamedResponse|JsonResponse
    {
        $user = $request->user();

        abort_unless(Gate::forUser($user)->allows('download', $document), 403);

        $path = $this->files->absolutePath($document);

        if (! $path) {
            return response()->json(['message' => 'Fichier introuvable sur le serveur.'], 404);
        }

        $this->files->logAccess($document, $user, DocumentAccess::ACTION_DOWNLOAD, $request->ip());

        return Storage::disk('documents')->download(
            $document->file_path,
            $document->original_name
        );
    }

    /**
     * Mise à jour des métadonnées (pas le fichier : pour remplacer,
     * créer un nouveau document).
     */
    public function update(UpdateDocumentRequest $request, Document $document): JsonResponse
    {
        abort_unless(
            Gate::forUser($request->user())->allows('update', $document),
            403
        );

        $document->update($request->validated());

        return response()->json([
            'message' => 'Document mis à jour.',
            'document' => $document->fresh(),
        ]);
    }

    public function destroy(Request $request, Document $document): JsonResponse
    {
        abort_unless(
            Gate::forUser($request->user())->allows('delete', $document),
            403
        );

        $this->files->deleteFile($document);
        $document->delete();

        return response()->json(['message' => 'Document supprimé.']);
    }

    /**
     * Documents rattachés à un bien donné.
     */
    public function forAsset(Request $request, string $assetUuid): JsonResponse
    {
        abort_unless($request->user()->hasPermission('documents.view'), 403);

        $query = Document::where('asset_uuid', $assetUuid)->latest();

        if ($request->user()->hasRole('responsable_regional') && $request->user()->region) {
            $query->where(fn ($q) => $q->where('region', $request->user()->region)->orWhereNull('region'));
        }

        return response()->json($query->paginate($request->integer('per_page', 20)));
    }

    /**
     * Statistiques : par type, par statut, expirations proches.
     */
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(Gate::forUser($user)->allows('viewAny', Document::class), 403);

        $base = Document::query();

        if ($user->hasRole('responsable_regional') && $user->region) {
            $base->where(fn ($q) => $q->where('region', $user->region)->orWhereNull('region'));
        }

        return response()->json([
            'total' => (clone $base)->count(),
            'total_size' => (clone $base)->sum('size'),
            'by_type' => (clone $base)->selectRaw('type, count(*) as total')
                ->groupBy('type')->pluck('total', 'type'),
            'by_status' => (clone $base)->selectRaw('status, count(*) as total')
                ->groupBy('status')->pluck('total', 'status'),
            'expiring_30d' => (clone $base)->whereNotNull('expires_at')
                ->where('expires_at', '>=', now()->toDateString())
                ->where('expires_at', '<=', now()->addDays(30)->toDateString())->count(),
            'expired' => (clone $base)->where('expires_at', '<', now()->toDateString())->count(),
        ]);
    }

    /**
     * Journal d'accès d'un document (audit).
     */
    public function accesses(Request $request, Document $document): JsonResponse
    {
        abort_unless($request->user()->hasPermission('documents.view'), 403);

        return response()->json(
            $document->accesses()->latest()->paginate($request->integer('per_page', 50))
        );
    }
}
