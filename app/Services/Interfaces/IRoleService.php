<?php

namespace App\Services\Interfaces;

use App\Models\Role;

/**
 * Rôles fonctionnels (SFD §3.3). Les rôles système (Role::SYSTEME) ne peuvent être
 * ni renommés, ni désactivés, ni supprimés.
 */
interface IRoleService
{
    /** Crée un rôle, ou restaure (vierge) un rôle supprimé qui porte ce libellé. */
    public function creer(array $data): Role;

    public function modifier(Role $role, array $data): Role;

    public function changerStatut(Role $role, bool $actif): Role;

    /** Suppression logique ; refusée pour un rôle système ou attribué. */
    public function supprimer(Role $role): void;

    /** Remplace l'ensemble des permissions du rôle (identifiants inexistants ignorés). */
    public function synchroniserPermissions(Role $role, array $permissionIds): Role;
}
