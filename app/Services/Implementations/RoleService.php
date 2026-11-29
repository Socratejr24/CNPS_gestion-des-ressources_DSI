<?php

namespace App\Services\Implementations;

use App\Exceptions\RegleMetierException;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Interfaces\IRoleService;
use Illuminate\Support\Facades\DB;

class RoleService implements IRoleService
{
    public function creer(array $data): Role
    {
        $data += ['is_active' => true];

        // Le libellé est unique en base, rôles supprimés compris : un rôle supprimé qui
        // porte ce libellé est restauré et repart vierge (ni utilisateurs ni permissions).
        $supprime = Role::onlyTrashed()->where('libelle', $data['libelle'] ?? null)->first();
        if ($supprime === null) {
            return Role::create($data);
        }

        return DB::transaction(function () use ($supprime, $data) {
            $supprime->restore();
            $supprime->utilisateurs()->detach();
            $supprime->permissions()->detach();
            $supprime->forceFill(['description' => null])->fill($data)->save();

            return $supprime;
        });
    }

    public function modifier(Role $role, array $data): Role
    {
        if ($role->estSysteme() && isset($data['libelle']) && $data['libelle'] !== $role->libelle) {
            throw new RegleMetierException("Le rôle « {$role->libelle} » est utilisé par l'application : il ne peut pas être renommé.");
        }

        $role->update($data);

        return $role;
    }

    public function changerStatut(Role $role, bool $actif): Role
    {
        if (! $actif && $role->estSysteme()) {
            throw new RegleMetierException("Le rôle « {$role->libelle} » est utilisé par l'application : il ne peut pas être désactivé.");
        }

        $role->update(['is_active' => $actif]);

        return $role;
    }

    public function supprimer(Role $role): void
    {
        if ($role->estSysteme()) {
            throw new RegleMetierException("Le rôle « {$role->libelle} » est utilisé par l'application : il ne peut pas être supprimé.");
        }

        $nombre = $role->utilisateurs()->count();
        if ($nombre > 0) {
            throw new RegleMetierException(
                "Impossible de supprimer ce rôle : il est attribué à {$nombre} utilisateur(s). Retirez-le d'abord ou désactivez-le."
            );
        }

        $role->delete();
    }

    public function synchroniserPermissions(Role $role, array $permissionIds): Role
    {
        $ids = array_values(array_unique(array_map('intval', $permissionIds)));
        $role->permissions()->sync(Permission::whereIn('id', $ids)->pluck('id')->all());

        return $role->load('permissions');
    }
}
