<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Ajout d'un bien (asset_uuid) à une campagne d'inventaire.
 */
class StoreCampaignItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'asset_uuid' => ['required', 'uuid'],
            'expected_service' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'asset_uuid.required' => 'Le bien (asset_uuid) est obligatoire.',
            'asset_uuid.uuid' => 'L\'identifiant du bien doit être un UUID valide.',
        ];
    }
}
