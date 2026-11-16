<?php

namespace App\Http\Requests;

use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', Rule::in([Asset::TYPE_MEUBLE, Asset::TYPE_IMMEUBLE])],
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
                Asset::STATUS_REFORME, Asset::STATUS_PERDU,
                Asset::STATUS_SORTI, Asset::STATUS_ARCHIVE,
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
}
