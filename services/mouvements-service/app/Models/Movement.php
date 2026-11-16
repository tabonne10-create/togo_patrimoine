<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Mouvement du cycle de vie d'un bien public.
 *
 * L'asset_uuid référence un bien du patrimoine-service (pas de FK :
 * bases séparées, communication par API REST).
 */
class Movement extends Model
{
    use HasFactory, HasUuids;

    // Statuts du cycle de validation
    public const STATUS_EN_ATTENTE = 'en_attente';
    public const STATUS_VALIDE = 'valide';
    public const STATUS_REJETE = 'rejete';
    public const STATUS_CONFIRME = 'confirme'; // arrivée confirmée (transferts/affectations)

    protected $fillable = [
        'asset_uuid',
        'movement_type_id',
        'origin_service',
        'destination_service',
        'motif',
        'movement_date',
        'region',
        'status',
        'comment',
        'requested_by',
        'requested_by_name',
        'validated_by',
        'validated_by_name',
        'validated_at',
        'confirmed_by',
        'confirmed_by_name',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'movement_date' => 'datetime',
            'validated_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(MovementType::class, 'movement_type_id');
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(Assignment::class);
    }

    public function repair(): HasOne
    {
        return $this->hasOne(Repair::class);
    }

    public function writeOff(): HasOne
    {
        return $this->hasOne(WriteOff::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_EN_ATTENTE;
    }

    public function isValidated(): bool
    {
        return in_array($this->status, [self::STATUS_VALIDE, self::STATUS_CONFIRME]);
    }
}
