<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création d'une campagne d'inventaire (miroir inventaire-service).
 */
class StoreCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission inventory.manage vérifiée dans le contrôleur
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'region' => ['nullable', Rule::in(['maritime', 'plateaux', 'centrale', 'kara', 'savanes'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la campagne est obligatoire.',
            'region.in' => 'Région invalide : maritime, plateaux, centrale, kara ou savanes.',
        ];
    }
}
