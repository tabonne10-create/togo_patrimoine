<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Déclaration d'une panne sur un bien.
 */
class StoreRepairRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'asset_uuid' => ['required', 'uuid'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'motif' => ['required', 'string', 'min:3', 'max:2000'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'movement_date' => ['nullable', 'date'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'asset_uuid.required' => 'Le bien (asset_uuid) est obligatoire.',
            'description.required' => 'La description de la panne est obligatoire.',
            'motif.required' => 'Le motif est obligatoire.',
        ];
    }
}
