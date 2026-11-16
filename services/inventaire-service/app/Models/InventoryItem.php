<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bien attendu dans une campagne d'inventaire.
 * asset_uuid référence le patrimoine-service (pas de FK inter-services).
 */
class InventoryItem extends Model
{
    use HasFactory, HasUuids;

    public const STATUS_EN_ATTENTE = 'en_attente';
    public const STATUS_PRESENT = 'present';
    public const STATUS_ABSENT = 'absent';
    public const STATUS_ENDOMMAGE = 'endommage';
    public const STATUS_NON_CONCERNE = 'non_concerne';

    protected $fillable = [
        'campaign_id',
        'asset_uuid',
        'asset_reference',
        'asset_name',
        'expected_service',
        'status',
        'scanned_at',
        'scanned_by',
        'scanned_by_name',
        'latitude',
        'longitude',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(InventoryCampaign::class, 'campaign_id');
    }
}
