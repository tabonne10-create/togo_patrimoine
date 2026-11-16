<?php

namespace App\Http\Requests;

use App\Models\WriteOff;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sortie du patrimoine : réforme, cession, destruction, perte, sortie définitive.
 */
class StoreWriteOffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'asset_uuid' => ['required', 'uuid'],
            'writeoff_type' => ['required', Rule::in([
                WriteOff::TYPE_REFORME,
                WriteOff::TYPE_CESSION,
                WriteOff::TYPE_DESTRUCTION,
                WriteOff::TYPE_PERTE,
                WriteOff::TYPE_SORTIE_DEFINITIVE,
            ])],
            'decision_reference' => ['nullable', 'string', 'max:255'],
            'effective_date' => ['nullable', 'date'],
            'motif' => ['required', 'string', 'min:3', 'max:2000'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'asset_uuid.required' => 'Le bien (asset_uuid) est obligatoire.',
            'writeoff_type.required' => 'Le type de sortie est obligatoire.',
            'writeoff_type.in' => 'Type invalide : reforme, cession, destruction, perte ou sortie_definitive.',
            'motif.required' => 'Le motif est obligatoire.',
        ];
    }
}
