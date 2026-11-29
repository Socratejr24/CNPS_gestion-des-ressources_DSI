<?php

namespace App\Services\Interfaces;

use App\Models\Permission;

/**
 * Catalogue des permissions. Les permissions système (Permission::SYSTEME) gardent leur
 * slug et ne peuvent pas être supprimées.
 */
interface IPermissionService
{
    /** Crée une permission, ou restaure (vierge) une permission supprimée qui porte ce slug. */
    public function creer(array $data): Permission;

    public function modifier(Permission $permission, array $data): Permission;

    public function changerStatut(Permission $permission, bool $actif): Permission;

    /** Retire la permission de tous les rôles puis la supprime (logiquement). */
    public function supprimer(Permission $permission): void;
}
