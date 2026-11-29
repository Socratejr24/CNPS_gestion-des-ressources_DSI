<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

/**
 * Applications : catalogue commun alimenté par tous les utilisateurs connectés.
 *
 *  - créer           : tout utilisateur connecté ;
 *  - modifier        : son créateur ou l'administrateur ;
 *  - activer/désactiver : l'administrateur seulement (d'autres utilisateurs peuvent s'en servir).
 */
class ApplicationPolicy
{
    public function create(User $utilisateur): bool
    {
        return $utilisateur->is_active;
    }

    public function update(User $utilisateur, Application $application): bool
    {
        return $utilisateur->estAdministrateur() || $application->created_by === $utilisateur->id;
    }

    public function changerStatut(User $utilisateur, Application $application): bool
    {
        return $utilisateur->estAdministrateur();
    }
}
