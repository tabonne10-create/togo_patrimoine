<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentAccess;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Stockage et diffusion des fichiers de documents.
 *
 * Les fichiers sont stockés hors de la base (disque `documents`,
 * par défaut storage/app/documents — non exposé publiquement).
 * Le téléchargement passe par une route autorisée qui journalise
 * chaque accès dans document_accesses.
 */
class DocumentService
{
    private const DISK = 'documents';
    private const MAX_SIZE = 10 * 1024 * 1024; // 10 Mo

    private const ALLOWED_MIMES = [
        'application/pdf',
        'image/jpeg', 'image/png', 'image/webp',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
    ];

    /**
     * Enregistre un fichier (upload multipart ou base64 mobile).
     *
     * @return array{path: string, name: string, mime: string, size: int, checksum: string}
     */
    public function storeFile(UploadedFile $file): array
    {
        if ($file->getSize() > self::MAX_SIZE) {
            throw new HttpException(422, 'Fichier trop volumineux (max 10 Mo).');
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new HttpException(422, "Type de fichier non autorisé : {$mime}");
        }

        $path = $file->store('documents/'.now()->format('Y/m'), self::DISK);

        return [
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'mime' => $mime,
            'size' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
        ];
    }

    /**
     * Variante base64 pour les uploads mobiles (connexion faible :
     * pas de multipart, payload unique compressible).
     */
    public function storeBase64(string $base64, string $filename): array
    {
        $binary = base64_decode($base64, true);
        if ($binary === false) {
            throw new HttpException(422, 'Contenu base64 invalide.');
        }

        if (strlen($binary) > self::MAX_SIZE) {
            throw new HttpException(422, 'Fichier trop volumineux (max 10 Mo).');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($tmp, $binary);
        $uploaded = new UploadedFile($tmp, $filename, null, null, true);

        try {
            return $this->storeFile($uploaded);
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * Journalise un accès (consultation ou téléchargement).
     */
    public function logAccess(Document $document, object $user, string $action, ?string $ip): void
    {
        DocumentAccess::create([
            'document_id' => $document->id,
            'user_id' => $user->id ?? null,
            'user_name' => $user->fullName() ?? null,
            'action' => $action,
            'ip_address' => $ip,
        ]);
    }

    /**
     * Chemin absolu du fichier pour streaming, ou null si absent.
     */
    public function absolutePath(Document $document): ?string
    {
        if (! Storage::disk(self::DISK)->exists($document->file_path)) {
            return null;
        }

        return Storage::disk(self::DISK)->path($document->file_path);
    }

    /**
     * Supprime le fichier physique puis l'entrée en base.
     */
    public function deleteFile(Document $document): void
    {
        Storage::disk(self::DISK)->delete($document->file_path);
    }
}
