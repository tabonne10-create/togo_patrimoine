<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetHistory extends Model
{
    use HasFactory, HasUuids;

    // Événements tracés dans l'historique du bien
    public const EVENT_CREATION = 'creation';
    public const EVENT_MODIFICATION = 'modification';
    public const EVENT_AFFECTATION = 'affectation';
    public const EVENT_TRANSFERT = 'transfert';
    public const EVENT_ETAT = 'etat';
    public const EVENT_LOCALISATION = 'localisation';
    public const EVENT_INVENTAIRE = 'inventaire';
    public const EVENT_DOCUMENT = 'document';
    public const EVENT_ALERTE = 'alerte';

    protected $fillable = [
        'asset_id',
        'event_type',
        'description',
        'old_values',
        'new_values',
        'performed_by',
        'performed_by_name',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
