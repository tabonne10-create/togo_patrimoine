<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use HasFactory, HasUuids;

    // Types de biens
    public const TYPE_MEUBLE = 'meuble';
    public const TYPE_IMMEUBLE = 'immeuble';

    // États du bien
    public const CONDITION_BON = 'bon';
    public const CONDITION_USAGE = 'usage';
    public const CONDITION_ABIME = 'abime';
    public const CONDITION_HORS_SERVICE = 'hors_service';

    // Statuts du cycle de vie
    public const STATUS_ACTIF = 'actif';
    public const STATUS_EN_PANNE = 'en_panne';
    public const STATUS_REFORME = 'reforme';
    public const STATUS_PERDU = 'perdu';
    public const STATUS_SORTI = 'sorti';
    public const STATUS_ARCHIVE = 'archive';

    protected $fillable = [
        'reference',
        'name',
        'type',
        'category_id',
        'serial_number',
        'acquisition_date',
        'acquisition_value',
        'condition',
        'status',
        'location_id',
        'latitude',
        'longitude',
        'assigned_service',
        'responsible_user_uuid',
        'responsible_name',
        'qr_code',
        'last_inventory_at',
    ];

    protected function casts(): array
    {
        return [
            'acquisition_date' => 'date',
            'acquisition_value' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'last_inventory_at' => 'datetime',
        ];
    }

    // ---------- Relations ----------

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(AssetHistory::class)->latest();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AssetDocument::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(AssetAlert::class);
    }

    // ---------- Helpers ----------

    /**
     * Génère la prochaine référence unique : PAT-AAAA-NNNNN
     */
    public static function generateReference(): string
    {
        $year = now()->year;
        $prefix = "PAT-{$year}-";

        $last = static::where('reference', 'like', $prefix.'%')
            ->orderByDesc('reference')
            ->value('reference');

        $next = $last ? ((int) substr($last, -5)) + 1 : 1;

        return $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Payload encodé dans le QR code (scan terrain).
     */
    public function qrPayload(): string
    {
        return 'togopatrim://asset/'.$this->id;
    }

    public function isLocalized(): bool
    {
        return $this->location_id !== null;
    }

    /**
     * Jours depuis le dernier inventaire (null si jamais inventorié).
     */
    public function daysSinceInventory(): ?int
    {
        if (! $this->last_inventory_at) {
            return null;
        }

        return (int) $this->last_inventory_at->diffInDays(now());
    }

    public function unresolvedAlerts(): HasMany
    {
        return $this->alerts()->where('is_resolved', false);
    }
}
