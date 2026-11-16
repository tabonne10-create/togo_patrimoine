<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Retour d'un bien après réparation.
 */
class CompleteRepairRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'return_condition' => ['nullable', Rule::in([
                'bon', 'usage', 'abime', 'hors_service',
            ])],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
