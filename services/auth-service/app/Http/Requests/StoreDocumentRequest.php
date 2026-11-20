<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Association d'un document à un bien (documents-service).
 * Le fichier transite en multipart par la passerelle, jamais
 * d'URL publique ni de chemin de stockage exposé.
 */
class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission documents.manage vérifiée dans le contrôleur
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in([
                'photo', 'facture', 'contrat', 'pv', 'garantie', 'justificatif', 'autre',
            ])],
            'description' => ['nullable', 'string', 'max:2000'],
            'asset_uuid' => ['required', 'uuid'],
            'expires_at' => ['nullable', 'date'],
            'file' => ['required', 'file', 'max:10240',
                'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,txt'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Le titre du document est obligatoire.',
            'type.required' => 'Le type de document est obligatoire.',
            'type.in' => 'Type de document invalide.',
            'asset_uuid.required' => 'Le bien concerné est obligatoire.',
            'file.required' => 'Veuillez sélectionner un fichier.',
            'file.max' => 'Le fichier ne doit pas dépasser 10 Mo.',
            'file.mimes' => 'Formats acceptés : PDF, JPG, PNG, WEBP, Office, TXT.',
        ];
    }
}
