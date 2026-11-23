<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Scan unitaire d'un QR code pendant une campagne en cours.
 */
class StoreScanRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:500'], // QR brut, référence, n° série ou uuid
            'scanned_at' => ['nullable', 'date'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'device_id' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'campaign_id.required' => 'La campagne est obligatoire.',
            'code.required' => 'Le code scanné est obligatoire.',
        ];
    }
}
