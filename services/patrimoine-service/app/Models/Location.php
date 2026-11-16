<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory, HasUuids;

    // Les 5 régions du Togo + types de lieux
    public const REGIONS = [
        'maritime' => 'Région Maritime',
        'plateaux' => 'Région des Plateaux',
        'centrale' => 'Région Centrale',
        'kara' => 'Région de la Kara',
        'savanes' => 'Région des Savanes',
    ];

    public const TYPE_REGION = 'region';
    public const TYPE_VILLE = 'ville';
    public const TYPE_COMMUNE = 'commune';
    public const TYPE_SITE = 'site'; // bâtiment, terrain, infrastructure

    protected $fillable = [
        'name',
        'type',
        'region',
        'prefecture',
        'commune',
        'latitude',
        'longitude',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    /**
     * Libellé lisible de la région.
     */
    public function regionLabel(): ?string
    {
        return $this->region ? (self::REGIONS[$this->region] ?? $this->region) : null;
    }
}
