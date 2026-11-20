<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création d'un bien via la passerelle web.
 * Miroir des règles du patrimoine-service (revalidation côté aval).
 */
class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission assets.create vérifiée dans le contrôleur
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['meuble', 'immeuble'])],
            'category_id' => ['nullable', 'uuid'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'acquisition_date' => ['nullable', 'date'],
            'acquisition_value' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['nullable', Rule::in(['bon', 'usage', 'abime', 'hors_service'])],
            'status' => ['nullable', Rule::in([
                'actif', 'en_panne', 'reforme', 'perdu', 'sorti',
            ])],
            'location_id' => ['nullable', 'uuid'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'assigned_service' => ['nullable', 'string', 'max:150'],
            'responsible_name' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom (désignation) du bien est obligatoire.',
            'type.required' => 'Le type de bien est obligatoire (meuble ou immeuble).',
            'type.in' => 'Le type doit être « meuble » ou « immeuble ».',
            'latitude.between' => 'La latitude doit être comprise entre -90 et 90.',
            'longitude.between' => 'La longitude doit être comprise entre -180 et 180.',
        ];
    }
}
