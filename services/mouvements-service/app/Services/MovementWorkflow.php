<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Movement;
use App\Models\MovementType;
use App\Models\Repair;
use App\Models\WriteOff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Logique métier du cycle de vie des mouvements.
 *
 * Centralise : vérification du bien auprès du patrimoine-service,
 * règles d'interdiction, création mouvement + détail, validation,
 * rejet et confirmation d'arrivée — toujours dans une transaction.
 */
class MovementWorkflow
{
    /** Statuts du bien (patrimoine-service) qui bloquent certains mouvements. */
    private const BLOCKING_TRANSFER = ['en_panne', 'reforme', 'archive'];
    private const BLOCKING_ASSIGN = ['reforme', 'archive'];

    public function __construct(private AssetClient $assets) {}

    /**
     * Affectation ou transfert d'un bien vers un service.
     *
     * @param  string  $typeCode  MovementType::AFFECTATION ou TRANSFERT
     */
    public function createAssignment(Request $request, string $typeCode): Movement
    {
        $data = $request->validate([
            'asset_uuid' => ['required', 'uuid'],
            'from_service' => ['nullable', 'string', 'max:255'],
            'to_service' => ['required', 'string', 'max:255'],
            'motif' => ['required', 'string', 'min:3', 'max:2000'],
            'movement_date' => ['nullable', 'date'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $asset = $this->resolveAsset($request, $data['asset_uuid']);

        // Règles d'interdiction
        if ($typeCode === MovementType::TRANSFERT) {
            if (in_array($asset['status'], self::BLOCKING_TRANSFER)) {
                throw new HttpException(422, "Transfert impossible : le bien est « {$asset['status']} ».");
            }
            $this->guardNoOpenRepair($data['asset_uuid']);
        } else {
            if (in_array($asset['status'], self::BLOCKING_ASSIGN)) {
                throw new HttpException(422, "Affectation impossible : le bien est « {$asset['status']} ».");
            }
        }

        return DB::transaction(function () use ($request, $data, $typeCode, $asset) {
            $movement = $this->createMovement($request, $typeCode, $data, $asset);

            Assignment::create([
                'movement_id' => $movement->id,
                'asset_uuid' => $data['asset_uuid'],
                'from_service' => $data['from_service'] ?? $asset['assigned_service'],
                'to_service' => $data['to_service'],
                'assigned_at' => $data['movement_date'] ?? now(),
            ]);

            return $movement->fresh(['type', 'assignment']);
        });
    }

    /**
     * Déclaration d'une panne sur un bien.
     */
    public function declareBreakdown(Request $request): Movement
    {
        $data = $request->validate([
            'asset_uuid' => ['required', 'uuid'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'motif' => ['required', 'string', 'min:3', 'max:2000'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'movement_date' => ['nullable', 'date'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $asset = $this->resolveAsset($request, $data['asset_uuid']);
        $this->guardNoOpenRepair($data['asset_uuid']);

        return DB::transaction(function () use ($request, $data, $asset) {
            $movement = $this->createMovement($request, MovementType::PANNE, $data, $asset);

            Repair::create([
                'movement_id' => $movement->id,
                'asset_uuid' => $data['asset_uuid'],
                'description' => $data['description'],
                'reported_at' => $data['movement_date'] ?? now(),
                'cost' => $data['cost'] ?? null,
            ]);

            return $movement->fresh(['type', 'repair']);
        });
    }

    /**
     * Retour d'un bien après réparation : crée un mouvement
     * « retour_reparation » validé automatiquement et clôt la réparation.
     */
    public function completeRepair(Request $request, Repair $repair): Movement
    {
        $repair->loadMissing('movement');

        if ($repair->returned_at !== null) {
            throw new HttpException(422, 'Ce bien a déjà été retourné après réparation.');
        }

        if ($repair->movement->status !== Movement::STATUS_VALIDE) {
            throw new HttpException(422, 'La réparation doit être validée avant le retour du bien.');
        }

        $data = $request->validate([
            'return_condition' => ['nullable', 'string', 'max:50'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use ($request, $repair, $data) {
            $repair->update([
                'returned_at' => now(),
                'return_condition' => $data['return_condition'] ?? null,
                'cost' => $data['cost'] ?? $repair->cost,
            ]);

            $user = $request->user();

            // Mouvement de retour, validé sans attendre (opération de clôture)
            $type = MovementType::where('code', MovementType::RETOUR_REPARATION)->firstOrFail();

            return Movement::create([
                'asset_uuid' => $repair->asset_uuid,
                'movement_type_id' => $type->id,
                'origin_service' => 'Atelier de maintenance',
                'destination_service' => $repair->movement->destination_service,
                'motif' => 'Retour du bien après réparation (réf. mouvement '.$repair->movement_id.').',
                'movement_date' => now(),
                'region' => $repair->movement->region,
                'status' => Movement::STATUS_VALIDE,
                'comment' => $data['comment'] ?? null,
                'requested_by' => $user?->id,
                'requested_by_name' => $user?->fullName(),
                'validated_by' => $user?->id,
                'validated_by_name' => $user?->fullName(),
                'validated_at' => now(),
            ]);
        });
    }

    /**
     * Sortie du patrimoine : réforme, cession, destruction, perte, sortie définitive.
     */
    public function createWriteOff(Request $request): Movement
    {
        $data = $request->validate([
            'asset_uuid' => ['required', 'uuid'],
            'writeoff_type' => ['required', 'string'],
            'decision_reference' => ['nullable', 'string', 'max:255'],
            'effective_date' => ['nullable', 'date'],
            'motif' => ['required', 'string', 'min:3', 'max:2000'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $asset = $this->resolveAsset($request, $data['asset_uuid']);
        $this->guardWriteOff($data['asset_uuid'], $data['writeoff_type'], $asset);

        return DB::transaction(function () use ($request, $data, $asset) {
            $movement = $this->createMovement($request, $data['writeoff_type'], $data, $asset);

            WriteOff::create([
                'movement_id' => $movement->id,
                'asset_uuid' => $data['asset_uuid'],
                'writeoff_type' => $data['writeoff_type'],
                'decision_reference' => $data['decision_reference'] ?? null,
                'effective_date' => $data['effective_date'] ?? null,
                'decided_by' => $request->user()?->id,
                'decided_by_name' => $request->user()?->fullName(),
            ]);

            return $movement->fresh(['type', 'writeOff']);
        });
    }

    /**
     * Valide un mouvement en attente.
     */
    public function validateMovement(Request $request, Movement $movement): Movement
    {
        $this->guardPending($movement);

        $user = $request->user();
        $movement->update([
            'status' => Movement::STATUS_VALIDE,
            'validated_by' => $user?->id,
            'validated_by_name' => $user?->fullName(),
            'validated_at' => now(),
            'comment' => $request->input('comment', $movement->comment),
        ]);

        // Marque l'affectation/transfert comme confirmé côté enregistrement
        if ($movement->assignment) {
            // confirmed_at sera renseigné à l'arrivée via confirm()
        }

        return $movement->fresh(['type', 'assignment', 'repair', 'writeOff']);
    }

    /**
     * Rejette un mouvement en attente.
     */
    public function rejectMovement(Request $request, Movement $movement): Movement
    {
        $this->guardPending($movement);

        $user = $request->user();
        $movement->update([
            'status' => Movement::STATUS_REJETE,
            'validated_by' => $user?->id,
            'validated_by_name' => $user?->fullName(),
            'validated_at' => now(),
            'comment' => $request->input('comment') ?? $movement->comment,
        ]);

        return $movement->fresh(['type', 'assignment', 'repair', 'writeOff']);
    }

    /**
     * Confirme l'arrivée d'un bien (affectation/transfert validé).
     */
    public function confirmArrival(Request $request, Movement $movement): Movement
    {
        if (! $movement->isValidated()) {
            throw new HttpException(422, 'Seul un mouvement validé peut être confirmé à l\'arrivée.');
        }

        if (! $movement->assignment) {
            throw new HttpException(422, 'Ce mouvement n\'est pas une affectation/transfert.');
        }

        if ($movement->status === Movement::STATUS_CONFIRME) {
            throw new HttpException(422, 'Ce mouvement est déjà confirmé.');
        }

        $user = $request->user();

        return DB::transaction(function () use ($movement, $user) {
            $movement->update([
                'status' => Movement::STATUS_CONFIRME,
                'confirmed_by' => $user?->id,
                'confirmed_by_name' => $user?->fullName(),
                'confirmed_at' => now(),
            ]);

            $movement->assignment->update(['confirmed_at' => now()]);

            return $movement->fresh(['type', 'assignment']);
        });
    }

    // ------------------------------------------------------------------

    private function resolveAsset(Request $request, string $assetUuid): array
    {
        $result = $this->assets->find($request->bearerToken(), $assetUuid);

        return match ($result['status']) {
            'ok' => $result['asset'],
            'not_found' => throw new HttpException(404, 'Bien introuvable dans le patrimoine-service.'),
            default => throw new HttpException(503, 'Patrimoine-service injoignable, mouvement impossible.'),
        };
    }

    private function createMovement(Request $request, string $typeCode, array $data, array $asset): Movement
    {
        $type = MovementType::where('code', $typeCode)->where('is_active', true)->firstOrFail();
        $user = $request->user();

        return Movement::create([
            'asset_uuid' => $data['asset_uuid'],
            'movement_type_id' => $type->id,
            'origin_service' => $data['from_service'] ?? null,
            'destination_service' => $data['to_service'] ?? null,
            'motif' => $data['motif'],
            'movement_date' => $data['movement_date'] ?? now(),
            'region' => $asset['region'] ?? null,
            'status' => Movement::STATUS_EN_ATTENTE,
            'comment' => $data['comment'] ?? null,
            'requested_by' => $user?->id,
            'requested_by_name' => $user?->fullName(),
        ]);
    }

    private function guardNoOpenRepair(string $assetUuid): void
    {
        $open = Repair::where('asset_uuid', $assetUuid)
            ->whereNull('returned_at')
            ->whereHas('movement', fn ($q) => $q->whereIn('status', [
                Movement::STATUS_EN_ATTENTE, Movement::STATUS_VALIDE,
            ]))
            ->exists();

        if ($open) {
            throw new HttpException(422, 'Ce bien est déjà en réparation : transfert impossible.');
        }
    }

    private function guardWriteOff(string $assetUuid, string $type, array $asset): void
    {
        // Idempotence : une sortie déjà actée ne peut pas être répétée
        $exists = WriteOff::where('asset_uuid', $assetUuid)
            ->where('writeoff_type', $type)
            ->whereHas('movement', fn ($q) => $q->whereIn('status', [
                Movement::STATUS_VALIDE, Movement::STATUS_CONFIRME,
            ]))
            ->exists();

        if ($exists) {
            throw new HttpException(422, "Ce bien a déjà fait l'objet d'une sortie « {$type} » validée.");
        }

        // Cohérence avec l'état déclaré par le patrimoine-service
        if ($type === WriteOff::TYPE_REFORME && $asset['status'] === 'reforme') {
            throw new HttpException(422, 'Ce bien est déjà réformé.');
        }
        if (in_array($type, [WriteOff::TYPE_CESSION, WriteOff::TYPE_DESTRUCTION, WriteOff::TYPE_PERTE])
            && $asset['status'] === 'archive') {
            throw new HttpException(422, 'Ce bien est déjà sorti du patrimoine (archivé).');
        }
    }

    private function guardPending(Movement $movement): void
    {
        if ($movement->status !== Movement::STATUS_EN_ATTENTE) {
            throw new HttpException(422, "Seul un mouvement « en attente » peut être traité (actuel : {$movement->status}).");
        }
    }
}
