<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Détail d'un mouvement de sortie du patrimoine
 * (réforme, cession, destruction, perte, sortie définitive).
 */
class WriteOff extends Model
{
    use HasFactory, HasUuids;

    public const TYPE_REFORME = 'reforme';
    public const TYPE_CESSION = 'cession';
    public const TYPE_DESTRUCTION = 'destruction';
    public const TYPE_PERTE = 'perte';
    public const TYPE_SORTIE_DEFINITIVE = 'sortie_definitive';

    protected $fillable = [
        'movement_id',
        'asset_uuid',
        'writeoff_type',
        'decision_reference',
        'effective_date',
        'decided_by',
        'decided_by_name',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
        ];
    }

    public function movement(): BelongsTo
    {
        return $this->belongsTo(Movement::class);
    }
}
