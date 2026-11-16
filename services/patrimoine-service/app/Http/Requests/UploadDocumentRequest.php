<?php

namespace App\Http\Requests;

use App\Models\AssetDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::in([
                AssetDocument::TYPE_PHOTO, AssetDocument::TYPE_FACTURE,
                AssetDocument::TYPE_ACTE, AssetDocument::TYPE_TITRE_FONCIER,
                AssetDocument::TYPE_ASSURANCE, AssetDocument::TYPE_RAPPORT,
                AssetDocument::TYPE_AUTRE,
            ])],
            'file' => ['required', 'file', 'max:20480', 'mimes:jpg,jpeg,png,pdf,webp'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Veuillez sélectionner un fichier.',
            'file.max' => 'Le fichier ne doit pas dépasser 20 Mo.',
            'file.mimes' => 'Formats acceptés : JPG, PNG, WEBP, PDF.',
        ];
    }
}
