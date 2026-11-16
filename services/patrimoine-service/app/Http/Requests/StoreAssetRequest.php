<?php

namespace App\Http\Requests;

use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // contrôlé par le middleware 'permission'
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in([Asset::TYPE_MEUBLE, Asset::TYPE_IMMEUBLE])],
            'category_id' => ['nullable', 'exists:categories,id'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'acquisition_date' => ['nullable', 'date'],
            'acquisition_value' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['nullable', Rule::in([
                Asset::CONDITION_BON, Asset::CONDITION_USAGE,
                Asset::CONDITION_ABIME, Asset::CONDITION_HORS_SERVICE,
            ])],
            'status' => ['nullable', Rule::in([
                Asset::STATUS_ACTIF, Asset::STATUS_EN_PANNE,
                Asset::STATUS_REFORME, Asset::STATUS_PERDU, Asset::STATUS_SORTI,
            ])],
            'location_id' => ['nullable', 'exists:locations,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'assigned_service' => ['nullable', 'string', 'max:150'],
            'responsible_user_uuid' => ['nullable', 'uuid'],
            'responsible_name' => ['nullable', 'string', 'max:150'],
            'last_inventory_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du bien est obligatoire.',
            'type.required' => 'Le type de bien est obligatoire (meuble ou immeuble).',
            'type.in' => 'Le type doit être « meuble » ou « immeuble ».',
            'latitude.between' => 'La latitude doit être comprise entre -90 et 90.',
            'longitude.between' => 'La longitude doit être comprise entre -180 et 180.',
        ];
    }
}
