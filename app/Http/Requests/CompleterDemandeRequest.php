<?php

namespace App\Http\Requests;

/**
 * Modification d'une demande en réponse à une demande d'informations complémentaires :
 * mêmes champs que le formulaire de demande, plus la réponse (obligatoire).
 */
class CompleterDemandeRequest extends DemandeRequest
{
    public function rules(): array
    {
        $regles = parent::rules();
        unset($regles['action']);
        $regles['reponse'] = ['required', 'string', 'max:5000'];

        return $regles;
    }

    public function messages(): array
    {
        return parent::messages() + ['reponse.required' => 'Saisissez votre réponse à la question posée.'];
    }

    public function attributes(): array
    {
        return parent::attributes() + ['reponse' => 'réponse'];
    }

    public function donnees(): array
    {
        $data = $this->safe()->except(['action', 'reponse']);
        $data['lignes'] = $this->validated('lignes', []);

        return $data;
    }
}
