<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\ServiceGateway;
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
}
