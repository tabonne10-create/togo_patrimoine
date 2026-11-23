<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Signalement manuel d'un écart ou mise à jour de son statut.
 */
class StoreDiscrepancyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'campaign_id' => ['required', 'uuid'],
            'client_ref' => ['nullable', 'uuid'],
            'asset_uuid' => ['nullable', 'uuid'],
            'type' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
