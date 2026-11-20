<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Modification d'un bien via la passerelle web.
 */
class UpdateAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission assets.update vérifiée dans le contrôleur
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', Rule::in(['meuble', 'immeuble'])],
            'category_id' => ['nullable', 'uuid'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'acquisition_date' => ['nullable', 'date'],
            'acquisition_value' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['nullable', Rule::in(['bon', 'usage', 'abime', 'hors_service'])],
            'status' => ['nullable', Rule::in([
                'actif', 'en_panne', 'reforme', 'perdu', 'sorti', 'archive',
            ])],
            'location_id' => ['nullable', 'uuid'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'assigned_service' => ['nullable', 'string', 'max:150'],
            'responsible_name' => ['nullable', 'string', 'max:150'],
        ];
    }
}
