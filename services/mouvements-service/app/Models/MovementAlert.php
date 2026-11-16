<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alerte patrimoniale générée par le mouvements-service
 * (transfert non confirmé, panne longue, validation en retard...).
 */
class MovementAlert extends Model
{
    use HasFactory, HasUuids;

    public const TYPE_TRANSFERT_NON_CONFIRME = 'transfert_non_confirme';
    public const TYPE_PANNE_LONGUE = 'panne_longue';
    public const TYPE_PANNES_FREQUENTES = 'pannes_frequentes';
    public const TYPE_EN_ATTENTE_VALIDATION = 'en_attente_validation';
    public const TYPE_REFORME = 'reforme';
    public const TYPE_PERTE = 'perte';

    public const SEVERITY_INFO = 'info';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_CRITICAL = 'critical';

    protected $fillable = [
        'asset_uuid',
        'movement_id',
        'type',
        'severity',
        'message',
        'detected_at',
        'is_resolved',
        'resolved_at',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
            'is_resolved' => 'boolean',
        ];
    }

    public function movement(): BelongsTo
    {
        return $this->belongsTo(Movement::class);
    }

    public function scopeUnresolved($query)
    {
        return $query->where('is_resolved', false);
    }

    public function resolve(?string $resolvedBy = null): void
    {
        $this->update([
            'is_resolved' => true,
            'resolved_at' => now(),
            'resolved_by' => $resolvedBy,
        ]);
    }
}
