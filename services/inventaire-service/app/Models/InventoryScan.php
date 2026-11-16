<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scan d'un QR code pendant une campagne.
 * Enregistré en direct ou synchronisé depuis le mode hors ligne
 * (client_ref = identifiant généré par l'appareil, idempotence).
 */
class InventoryScan extends Model
{
    use HasFactory, HasUuids;

    public const RESULT_TROUVE = 'trouve';
    public const RESULT_ABSENT = 'absent';   // QR scanné mais bien non trouvé sur place
    public const RESULT_INCONNU = 'inconnu'; // QR inconnu du patrimoine

    public const SOURCE_LIVE = 'live';
    public const SOURCE_OFFLINE = 'offline';

    protected $fillable = [
        'campaign_id',
        'client_ref',
        'asset_uuid',
        'qr_code',
        'result',
        'scanned_at',
        'synced_at',
        'latitude',
        'longitude',
        'scanned_by',
        'scanned_by_name',
        'device_id',
        'source',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
            'synced_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(InventoryCampaign::class, 'campaign_id');
    }
}
