<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Détail d'un mouvement d'affectation ou de transfert.
 */
class Assignment extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'movement_id',
        'asset_uuid',
        'from_service',
        'to_service',
        'assigned_at',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function movement(): BelongsTo
    {
        return $this->belongsTo(Movement::class);
    }
}
