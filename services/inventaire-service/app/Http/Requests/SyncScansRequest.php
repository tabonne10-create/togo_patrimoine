<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Synchronisation hors ligne : batch de scans enregistrés sur
 * l'appareil pendant une campagne (mode terrain sans réseau).
 */
class SyncScansRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'campaign_id' => ['required', 'uuid'],
            'scans' => ['required', 'array', 'min:1', 'max:500'],
            'scans.*.client_ref' => ['nullable', 'uuid'],          // idempotence
            'scans.*.code' => ['required', 'string', 'max:500'],
            'scans.*.scanned_at' => ['nullable', 'date'],
            'scans.*.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'scans.*.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'scans.*.device_id' => ['nullable', 'string', 'max:100'],
            'scans.*.notes' => ['nullable', 'string', 'max:2000'],
            'scans.*.source' => ['nullable', Rule::in(['live', 'offline'])],
        ];
    }

    public function messages(): array
    {
        return [
            'campaign_id.required' => 'La campagne est obligatoire.',
            'scans.required' => 'La liste des scans est obligatoire.',
            'scans.*.code.required' => 'Chaque scan doit contenir un code.',
        ];
    }
}
