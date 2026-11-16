<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Movement;
use App\Models\MovementAlert;
use App\Models\MovementType;
use App\Models\Repair;
use App\Models\WriteOff;
use Illuminate\Support\Facades\DB;

/**
 * Détection automatique des alertes liées aux mouvements.
 *
 * Règles :
 * - transfert_non_confirme : affectation/transfert validé non confirmé > 48 h
 * - panne_longue           : réparation validée non retournée > 30 jours
 * - pannes_frequentes      : >= 3 réparations validées pour un même bien
 * - en_attente_validation  : mouvement en attente > 7 jours
 * - reforme / perte        : mouvement de sortie validé
 *
 * Une alerte non résolue n'est pas dupliquée ; elle est résolue
 * automatiquement quand la condition disparaît (sauf reforme/perte
 * qui restent visibles jusqu'à résolution manuelle).
 */
class MovementAlertService
{
    private const CONFIRM_DELAY_HOURS = 48;
    private const PANNE_DELAY_DAYS = 30;
    private const PANNE_FREQUENCY = 3;
    private const VALIDATION_DELAY_DAYS = 7;

    /**
     * @return array{created: int, resolved: int}
     */
    public function scan(): array
    {
        $created = 0;
        $resolved = 0;

        // Index des alertes non résolues : "type:asset_uuid"
        $openAlerts = MovementAlert::unresolved()->get()
            ->keyBy(fn (MovementAlert $a) => $a->type.':'.($a->asset_uuid ?? 'global'));

        $detected = collect()
            ->merge($this->detectUnconfirmedTransfers())
            ->merge($this->detectLongRepairs())
            ->merge($this->detectFrequentRepairs())
            ->merge($this->detectPendingValidations())
            ->merge($this->detectWriteOffs());

        foreach ($detected as $alertData) {
            $key = $alertData['type'].':'.($alertData['asset_uuid'] ?? 'global');

            if (! $openAlerts->has($key)) {
                MovementAlert::create($alertData + ['detected_at' => now()]);
                $created++;
            }
        }

        // Résolution automatique des alertes transitoires :
        // si la condition n'est plus remplie pour ce bien, on résout.
        $transientTypes = [
            MovementAlert::TYPE_TRANSFERT_NON_CONFIRME,
            MovementAlert::TYPE_PANNE_LONGUE,
            MovementAlert::TYPE_PANNES_FREQUENTES,
            MovementAlert::TYPE_EN_ATTENTE_VALIDATION,
        ];

        foreach ($openAlerts as $alert) {
            if (! in_array($alert->type, $transientTypes)) {
                continue;
            }

            $stillDetected = $detected->contains(
                fn ($d) => $d['type'] === $alert->type && ($d['asset_uuid'] ?? null) === $alert->asset_uuid
            );

            if (! $stillDetected) {
                $alert->resolve('system');
                $resolved++;
            }
        }

        return ['created' => $created, 'resolved' => $resolved];
    }

    private function detectUnconfirmedTransfers(): \Illuminate\Support\Collection
    {
        $limit = now()->subHours(self::CONFIRM_DELAY_HOURS);

        return Assignment::whereNull('confirmed_at')
            ->where('assigned_at', '<=', $limit)
            ->whereHas('movement', fn ($q) => $q->where('status', Movement::STATUS_VALIDE))
            ->with('movement.type')
            ->get()
            ->map(fn (Assignment $a) => [
                'asset_uuid' => $a->asset_uuid,
                'movement_id' => $a->movement_id,
                'type' => MovementAlert::TYPE_TRANSFERT_NON_CONFIRME,
                'severity' => MovementAlert::SEVERITY_WARNING,
                'message' => "Bien {$a->asset_uuid} transféré/affecté à « {$a->to_service} » non confirmé à l'arrivée depuis plus de ".self::CONFIRM_DELAY_HOURS.' h.',
            ]);
    }

    private function detectLongRepairs(): \Illuminate\Support\Collection
    {
        $limit = now()->subDays(self::PANNE_DELAY_DAYS);

        return Repair::whereNull('returned_at')
            ->whereHas('movement', fn ($q) => $q->where('status', Movement::STATUS_VALIDE))
            ->where('reported_at', '<=', $limit)
            ->get()
            ->map(fn (Repair $r) => [
                'asset_uuid' => $r->asset_uuid,
                'movement_id' => $r->movement_id,
                'type' => MovementAlert::TYPE_PANNE_LONGUE,
                'severity' => MovementAlert::SEVERITY_CRITICAL,
                'message' => "Bien {$r->asset_uuid} en réparation depuis plus de ".self::PANNE_DELAY_DAYS.' jours.',
            ]);
    }

    private function detectFrequentRepairs(): \Illuminate\Support\Collection
    {
        return Repair::select('asset_uuid')
            ->selectRaw('COUNT(*) as total')
            ->whereHas('movement', fn ($q) => $q->where('status', Movement::STATUS_VALIDE))
            ->groupBy('asset_uuid')
            ->havingRaw('COUNT(*) >= ?', [self::PANNE_FREQUENCY])
            ->get()
            ->map(fn ($row) => [
                'asset_uuid' => $row->asset_uuid,
                'movement_id' => null,
                'type' => MovementAlert::TYPE_PANNES_FREQUENTES,
                'severity' => MovementAlert::SEVERITY_WARNING,
                'message' => "Bien {$row->asset_uuid} fréquemment en panne ({$row->total} réparations validées).",
            ]);
    }

    private function detectPendingValidations(): \Illuminate\Support\Collection
    {
        $limit = now()->subDays(self::VALIDATION_DELAY_DAYS);

        return Movement::where('status', Movement::STATUS_EN_ATTENTE)
            ->where('created_at', '<=', $limit)
            ->get()
            ->map(fn (Movement $m) => [
                'asset_uuid' => $m->asset_uuid,
                'movement_id' => $m->id,
                'type' => MovementAlert::TYPE_EN_ATTENTE_VALIDATION,
                'severity' => MovementAlert::SEVERITY_INFO,
                'message' => "Mouvement {$m->type?->code} du bien {$m->asset_uuid} en attente de validation depuis plus de ".self::VALIDATION_DELAY_DAYS.' jours.',
            ]);
    }

    private function detectWriteOffs(): \Illuminate\Support\Collection
    {
        return WriteOff::whereHas('movement', fn ($q) => $q->where('status', Movement::STATUS_VALIDE))
            ->whereIn('writeoff_type', [WriteOff::TYPE_REFORME, WriteOff::TYPE_PERTE])
            ->get()
            ->map(fn (WriteOff $w) => [
                'asset_uuid' => $w->asset_uuid,
                'movement_id' => $w->movement_id,
                'type' => $w->writeoff_type === WriteOff::TYPE_REFORME
                    ? MovementAlert::TYPE_REFORME
                    : MovementAlert::TYPE_PERTE,
                'severity' => MovementAlert::SEVERITY_WARNING,
                'message' => "Bien {$w->asset_uuid} : ".($w->writeoff_type === WriteOff::TYPE_REFORME ? 'réforme' : 'perte').' actée (décision '.($w->decision_reference ?? 'sans référence').').',
            ]);
    }
}
