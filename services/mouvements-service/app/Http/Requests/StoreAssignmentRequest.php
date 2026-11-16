<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Champs communs à la création d'une affectation ou d'un transfert.
 */
class StoreAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // autorisation gérée par middleware + policy
    }

    public function rules(): array
    {
        return [
            'asset_uuid' => ['required', 'uuid'],
            'from_service' => ['nullable', 'string', 'max:255'],
            'to_service' => ['required', 'string', 'max:255'],
            'motif' => ['required', 'string', 'min:3', 'max:2000'],
            'movement_date' => ['nullable', 'date'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'asset_uuid.required' => 'Le bien (asset_uuid) est obligatoire.',
            'asset_uuid.uuid' => 'L\'identifiant du bien doit être un UUID valide.',
            'to_service.required' => 'Le service de destination est obligatoire.',
            'motif.required' => 'Le motif du mouvement est obligatoire.',
            'motif.min' => 'Le motif doit contenir au moins 3 caractères.',
        ];
    }
}
