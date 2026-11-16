<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Campagne d'inventaire physique (nationale, régionale ou locale).
 */
class InventoryCampaign extends Model
{
    use HasFactory, HasUuids;

    public const STATUS_BROUILLON = 'brouillon';
    public const STATUS_EN_COURS = 'en_cours';
    public const STATUS_TERMINEE = 'terminee';
    public const STATUS_CLOTUREE = 'cloturee';

    protected $fillable = [
        'name',
        'description',
        'region',
        'status',
        'start_date',
        'end_date',
        'created_by',
        'created_by_name',
        'validated_by',
        'validated_by_name',
        'validated_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'validated_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class, 'campaign_id');
    }

    public function scans(): HasMany
    {
        return $this->hasMany(InventoryScan::class, 'campaign_id');
    }

    public function discrepancies(): HasMany
    {
        return $this->hasMany(InventoryDiscrepancy::class, 'campaign_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_EN_COURS;
    }
}
