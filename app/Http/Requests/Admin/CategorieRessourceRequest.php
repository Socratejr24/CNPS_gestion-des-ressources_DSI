<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création / modification d'une catégorie de ressources (Administrateur).
 */
class CategorieRessourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('libelle')) {
            // « matériel » et « Matériel » désignent la même catégorie.
            $libelle = trim($this->input('libelle'));
            $this->merge(['libelle' => mb_strtoupper(mb_substr($libelle, 0, 1)).mb_substr($libelle, 1)]);
        }
    }

    public function rules(): array
    {
        return [
            'libelle' => ['required', 'string', 'max:100', Rule::unique('categories_ressources', 'libelle')->ignore($this->route('categorie'))],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['libelle' => 'libellé', 'description' => 'description'];
    }
}
