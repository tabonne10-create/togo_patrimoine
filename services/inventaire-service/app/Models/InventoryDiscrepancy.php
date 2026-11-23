<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Écart constaté lors d'une campagne d'inventaire.
 */
class InventoryDiscrepancy extends Model
{
    use HasFactory, HasUuids;

    public const TYPE_MANQUANT = 'manquant';                 // attendu mais non scanné
    public const TYPE_ENDOMMAGE = 'endommage';               // bien endommagé
    public const TYPE_LOCALISATION = 'localisation_douteuse'; // trouvé hors lieu attendu
    public const TYPE_HORS_CAMPAGNE = 'hors_campagne';       // scanné mais pas dans la campagne
    public const TYPE_DOUBLON = 'doublon';                   // QR scanné plusieurs fois

    public const TYPES = [
        self::TYPE_MANQUANT,
        self::TYPE_ENDOMMAGE,
        self::TYPE_LOCALISATION,
        self::TYPE_HORS_CAMPAGNE,
        self::TYPE_DOUBLON,
    ];

    public const STATUS_OUVERT = 'ouvert';
    public const STATUS_EN_COURS = 'en_cours';
    public const STATUS_RESOLU = 'resolu';
    public const STATUS_CLOS = 'clos';

    protected $fillable = [
        'client_ref',
        'campaign_id',
        'inventory_item_id',
        'asset_uuid',
        'type',
        'description',
        'status',
        'reported_by',
        'reported_by_name',
        'resolved_by',
        'resolved_by_name',
        'resolved_at',
        'resolution_notes',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(InventoryCampaign::class, 'campaign_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
