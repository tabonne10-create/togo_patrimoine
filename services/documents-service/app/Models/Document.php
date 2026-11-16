<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Document numérique rattaché à un bien du patrimoine
 * (ou à une campagne/mouvement via reference_*).
 *
 * asset_uuid / reference_uuid sont des références logiques vers
 * les autres microservices — aucune FK inter-bases.
 */
class Document extends Model
{
    use HasFactory, HasUuids;

    public const TYPE_PHOTO = 'photo';
    public const TYPE_FACTURE = 'facture';
    public const TYPE_CONTRAT = 'contrat';
    public const TYPE_PV = 'pv';                 // procès-verbal
    public const TYPE_GARANTIE = 'garantie';
    public const TYPE_JUSTIFICATIF = 'justificatif';
    public const TYPE_AUTRE = 'autre';

    public const TYPES = [
        self::TYPE_PHOTO, self::TYPE_FACTURE, self::TYPE_CONTRAT,
        self::TYPE_PV, self::TYPE_GARANTIE, self::TYPE_JUSTIFICATIF,
        self::TYPE_AUTRE,
    ];

    public const STATUS_ACTIF = 'actif';
    public const STATUS_ARCHIVE = 'archive';

    protected $fillable = [
        'title',
        'type',
        'description',
        'asset_uuid',
        'asset_reference',
        'asset_name',
        'region',
        'reference_type',   // asset | campaign | movement | null
        'reference_uuid',
        'file_path',
        'original_name',
        'mime_type',
        'size',
        'checksum',         // sha256 du fichier (intégrité)
        'uploaded_by',
        'uploaded_by_name',
        'status',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'date',
            'size' => 'integer',
        ];
    }

    public function accesses(): HasMany
    {
        return $this->hasMany(DocumentAccess::class);
    }

    /**
     * Le document est-il rattaché à un bien ?
     */
    public function isForAsset(): bool
    {
        return $this->reference_type === 'asset' || $this->asset_uuid !== null;
    }

    /**
     * Vrai si le document arrive à expiration dans les N jours.
     */
    public function isExpiringSoon(int $days = 30): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->isFuture()
            && $this->expires_at->lte(now()->addDays($days));
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
