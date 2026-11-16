<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Type de mouvement du cycle de vie d'un bien.
 * Table de référence seedée (affectation, transfert, panne, etc.).
 */
class MovementType extends Model
{
    use HasFactory, HasUuids;

    public const AFFECTATION = 'affectation';
    public const TRANSFERT = 'transfert';
    public const PANNE = 'panne';
    public const REPARATION = 'reparation';
    public const RETOUR_REPARATION = 'retour_reparation';
    public const REFORME = 'reforme';
    public const CESSION = 'cession';
    public const DESTRUCTION = 'destruction';
    public const PERTE = 'perte';
    public const SORTIE_DEFINITIVE = 'sortie_definitive';

    protected $fillable = [
        'code',
        'label',
        'description',
        'requires_validation',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requires_validation' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class);
    }
}
