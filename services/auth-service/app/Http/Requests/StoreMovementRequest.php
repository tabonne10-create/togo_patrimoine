<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création d'un mouvement patrimonial via la passerelle web.
 *
 * Le formulaire propose 8 opérations routées vers les endpoints
 * dédiés du mouvements-service :
 *   affectation / transfert          → /api/assignments | /api/transfers
 *   reparation                        → /api/repairs
 *   reforme, cession, destruction,
 *   perte, sortie_definitive          → /api/write-offs
 */
class StoreMovementRequest extends FormRequest
{
    public const OPERATIONS = [
        'affectation', 'transfert', 'reparation',
        'reforme', 'cession', 'destruction', 'perte', 'sortie_definitive',
    ];

    public function authorize(): bool
    {
        return true; // permission movements.create vérifiée dans le contrôleur
    }

    public function rules(): array
    {
        return [
            'operation' => ['required', Rule::in(self::OPERATIONS)],
            // Code du bien : référence, n° de série, QR métier ou uuid.
            // Résolu en asset_uuid auprès du patrimoine-service.
            'asset_code' => ['required', 'string', 'max:200'],
            'to_service' => ['required_if:operation,affectation,transfert', 'nullable', 'string', 'max:255'],
            'from_service' => ['nullable', 'string', 'max:255'],
            'description' => ['required_if:operation,reparation', 'nullable', 'string', 'min:5', 'max:2000'],
            'decision_reference' => ['nullable', 'string', 'max:255'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'movement_date' => ['nullable', 'date'],
            'motif' => ['required', 'string', 'min:3', 'max:2000'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'operation.required' => 'Le type d\'opération est obligatoire.',
            'operation.in' => 'Type d\'opération inconnu.',
            'asset_code.required' => 'Le code du bien est obligatoire (référence, n° de série ou QR code).',
            'to_service.required' => 'Le service de destination est obligatoire pour cette opération.',
            'description.required' => 'La description de la panne est obligatoire.',
            'motif.required' => 'Le motif est obligatoire.',
            'motif.min' => 'Le motif doit contenir au moins 3 caractères.',
        ];
    }
}
