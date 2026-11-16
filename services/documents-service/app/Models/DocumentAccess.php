<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Journal d'accès aux documents (consultation / téléchargement).
 * Traçabilité exigée pour les documents sensibles du patrimoine.
 */
class DocumentAccess extends Model
{
    use HasUuids;

    // Table en append-only : created_at a une valeur par défaut en base.
    public $timestamps = false;

    public const ACTION_VIEW = 'view';
    public const ACTION_DOWNLOAD = 'download';

    protected $fillable = [
        'document_id',
        'user_id',
        'user_name',
        'action',
        'ip_address',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
