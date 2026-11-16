<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Détail d'un mouvement de panne / réparation d'un bien.
 */
class Repair extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'movement_id',
        'asset_uuid',
        'description',
        'reported_at',
        'cost',
        'returned_at',
        'return_condition',
    ];

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'returned_at' => 'datetime',
            'cost' => 'decimal:2',
        ];
    }

    public function movement(): BelongsTo
    {
        return $this->belongsTo(Movement::class);
    }

    public function isOpen(): bool
    {
        return $this->returned_at === null;
    }
}
