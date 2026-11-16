<?php

namespace App\Http\Requests;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Upload d'un document : multipart (`file`) ou base64 (`file_base64`
 * + `filename`) pour les clients mobiles en faible connectivité.
 */
class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(Document::TYPES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'asset_uuid' => ['nullable', 'uuid'],
            'reference_type' => ['nullable', Rule::in(['asset', 'campaign', 'movement'])],
            'reference_uuid' => ['nullable', 'uuid', 'required_with:reference_type'],
            'expires_at' => ['nullable', 'date'],
            // Fichier : multipart OU base64 (un des deux requis)
            'file' => ['required_without:file_base64', 'file', 'max:10240',
                'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,txt'],
            'file_base64' => ['required_without:file', 'string'],
            'filename' => ['required_with:file_base64', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Le titre du document est obligatoire.',
            'type.required' => 'Le type de document est obligatoire.',
            'type.in' => 'Type invalide : '.implode(', ', Document::TYPES),
            'file.required_without' => 'Un fichier (file ou file_base64) est obligatoire.',
            'file_base64.required_without' => 'Un fichier (file ou file_base64) est obligatoire.',
            'file.max' => 'Le fichier ne doit pas dépasser 10 Mo.',
            'filename.required_with' => 'Le nom de fichier est requis pour un envoi base64.',
        ];
    }
}
