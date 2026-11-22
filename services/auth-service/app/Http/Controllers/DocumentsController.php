<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\ServiceGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Documents — lecture seule.
 *
 * La liste et les fichiers sont servis par documents-service via le
 * token de session (jamais exposé). Le téléchargement est proxyfié :
 * pas de lien direct vers le service, pas d'URL publique permanente,
 * pas de chemin de stockage révélé. Seules les permissions du service
 * (documents.view / policies) décident de l'accès.
 */
class DocumentsController extends Controller
{
    /**
     * Proxy de téléchargement d'un document autorisé.
     */
    public function download(Request $request, string $document): StreamedResponse
    {
        $gateway = ServiceGateway::for('documents');
        $response = $gateway->download($request->user(), $request, '/api/documents/'.rawurlencode($document).'/download');

        AuditLogger::log('document.download', $request->user(), 'Document', $document,
            null, ['ok' => $response !== null], $request);

        if (! $response) {
            abort(404, 'Document indisponible ou non autorisé.');
        }

        $filename = 'document';
        if (preg_match('/filename="?([^";]+)"?/i', (string) $response->header('Content-Disposition'), $m)) {
            $filename = basename($m[1]);
        }

        return response()->streamDownload(function () use ($response) {
            echo $response->body();
        }, $filename, [
            'Content-Type' => $response->header('Content-Type') ?: 'application/octet-stream',
        ]);
    }

    /**
     * Association d'un document à un bien : upload multipart proxyfié
     * vers documents-service (permission documents.manage vérifiée
     * côté serveur, fichier jamais exposé dans une URL publique).
     */
    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('documents.manage'), 403);

        $data = $request->validated();
        $assetUuid = $data['asset_uuid'];
        $file = $request->file('file');

        // Le document est rattaché au bien via reference_type/reference_uuid
        // (contrat documents-service) ; aucun chemin de stockage n'est manipulé.
        $result = ServiceGateway::for('documents')->upload(
            $request->user(), $request, '/api/documents',
            [
                'title' => $data['title'],
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'asset_uuid' => $assetUuid,
                'reference_type' => 'asset',
                'reference_uuid' => $assetUuid,
                'expires_at' => $data['expires_at'] ?? null,
            ],
            $file
        );

        AuditLogger::log('document.upload', $request->user(), 'Document',
            $result['ok'] ? ($result['data']['document']['id'] ?? null) : null,
            null, [
                'ok' => $result['ok'],
                'title' => $data['title'],
                'type' => $data['type'],
                'asset_uuid' => $assetUuid,
                'size' => $file->getSize(),
            ], $request);

        if (! $result['ok']) {
            return back()->withInput()->withErrors([
                'document' => $this->message($result, 'Envoi du document impossible.'),
            ]);
        }

        $this->notifyDocumentUpload($request, $assetUuid, $data['title']);

        return redirect()
            ->route('patrimoine.show', $assetUuid)
            ->with('succes', 'Document « '.$data['title'].' » associé au bien.');
    }

    /**
     * Notification : ciblée sur le responsable du bien si son uuid
     * est identifiable ; sinon groupe assets.update (hors auteur).
     */
    private function notifyDocumentUpload(Request $request, string $assetUuid, string $title): void
    {
        $notifications = app(NotificationService::class);
        $body = "Document « {$title} » associé au bien.";
        $link = '/patrimoine/'.$assetUuid;

        $asset = ServiceGateway::for('patrimoine')->get(
            $request->user(), $request, '/api/assets/'.$assetUuid
        );
        $responsibleId = $asset['ok'] ? ($asset['data']['asset']['responsible_user_uuid'] ?? $asset['data']['responsible_user_uuid'] ?? null) : null;
        $responsible = $responsibleId ? User::find($responsibleId) : null;

        if ($responsible && $responsible->is_active && $responsible->id !== $request->user()->id) {
            $notifications->notifyUser($responsible, 'document.upload', 'Nouveau document sur votre bien', $body, $link);

            return;
        }

        $notifications->notify(['assets.update'], 'document.upload',
            'Nouveau document associé à un bien', $body, $link, $request->user());
    }

    /**
     * Message d'erreur explicite, sans détail technique interne.
     */
    private function message(array $result, string $fallback): string
    {
        if ($result['status'] === 403) {
            return 'Votre compte ne dispose pas de la permission nécessaire pour cette action.';
        }
        if ($result['status'] === 404) {
            return 'Bien ou document introuvable.';
        }
        if ($result['status'] === 422) {
            return 'Document refusé : '.($result['message'] !== '' ? $result['message'] : 'fichier ou champs invalides.');
        }

        return $result['message'] !== '' ? $result['message'] : $fallback;
    }
}
