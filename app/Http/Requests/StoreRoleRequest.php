<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // On gérera les permissions plus tard
    }

    public function rules(): array
    {
        return [
            'libelle' => ['required', 'string', 'max:255', Rule::unique('roles', 'libelle')->withoutTrashed()],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }
}
