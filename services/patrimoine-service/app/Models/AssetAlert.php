<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetAlert extends Model
{
    use HasFactory, HasUuids;

    // Types d'alertes patrimoniales automatiques
    public const TYPE_NON_LOCALISE = 'non_localise';
    public const TYPE_INVENTAIRE_RETARD = 'inventaire_retard';
    public const TYPE_PANNES_FREQUENTES = 'pannes_frequentes';
    public const TYPE_SANS_RESPONSABLE = 'sans_responsable';
    public const TYPE_SANS_DOCUMENT = 'sans_document';
    public const TYPE_A_REFORMER = 'a_reformer';

    public const SEVERITY_INFO = 'info';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_CRITICAL = 'critical';

    protected $fillable = [
        'asset_id',
        'type',
        'severity',
        'message',
        'is_resolved',
        'detected_at',
        'resolved_at',
        'resolved_by',
        'resolved_by_name',
    ];

    protected function casts(): array
    {
        return [
            'is_resolved' => 'boolean',
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function scopeUnresolved($query)
    {
        return $query->where('is_resolved', false);
    }

    public function resolve(?string $userId = null, ?string $userName = null): void
    {
        $this->update([
            'is_resolved' => true,
            'resolved_at' => now(),
            'resolved_by' => $userId,
            'resolved_by_name' => $userName,
        ]);
    }
}
