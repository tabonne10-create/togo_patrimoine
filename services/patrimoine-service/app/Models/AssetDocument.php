<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDocument extends Model
{
    use HasFactory, HasUuids;

    public const TYPE_PHOTO = 'photo';
    public const TYPE_FACTURE = 'facture';
    public const TYPE_ACTE = 'acte';
    public const TYPE_TITRE_FONCIER = 'titre_foncier';
    public const TYPE_ASSURANCE = 'assurance';
    public const TYPE_RAPPORT = 'rapport';
    public const TYPE_AUTRE = 'autre';

    protected $fillable = [
        'asset_id',
        'type',
        'file_path',
        'original_name',
        'mime_type',
        'size',
        'uploaded_by',
        'uploaded_by_name',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
