<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création / modification d'une ressource du référentiel (SFD §5.3).
 * L'accès est restreint par le middleware `role:Administrateur` de la route.
 */
class RessourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('reference')) {
            $this->merge(['reference' => mb_strtoupper(trim($this->input('reference')))]);
        }
    }

    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:50', Rule::unique('ressources', 'reference')->ignore($this->route('ressource'))],
            'designation' => ['required', 'string', 'max:255'],
            'categorie_id' => ['required', 'integer', Rule::exists('categories_ressources', 'id')],
            'description' => ['nullable', 'string', 'max:2000'],
            'informations_complementaires' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'reference' => 'référence',
            'designation' => 'désignation',
            'categorie_id' => 'catégorie',
            'informations_complementaires' => 'informations complémentaires',
        ];
    }
}
