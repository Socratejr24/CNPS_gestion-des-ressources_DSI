<?php

namespace App\Services\Implementations;

use App\Exceptions\RegleMetierException;
use App\Models\Permission;
use App\Services\Interfaces\IPermissionService;
use Illuminate\Support\Facades\DB;

class PermissionService implements IPermissionService
{
    public function creer(array $data): Permission
    {
        $data += ['is_active' => true];

        // Le slug est unique en base, permissions supprimées comprises : une permission
        // supprimée qui porte ce slug est restaurée et repart vierge (rattachée à aucun rôle).
        $supprimee = Permission::onlyTrashed()->where('slug', $data['slug'] ?? null)->first();
        if ($supprimee === null) {
            return Permission::create($data);
        }

        return DB::transaction(function () use ($supprimee, $data) {
            $supprimee->restore();
            $supprimee->roles()->detach();
            $supprimee->forceFill(['description' => null])->fill($data)->save();

            return $supprimee;
        });
    }

    public function modifier(Permission $permission, array $data): Permission
    {
        if ($permission->estSysteme() && isset($data['slug']) && $data['slug'] !== $permission->slug) {
            throw new RegleMetierException("La permission « {$permission->slug} » est utilisée par l'application : son slug ne peut pas changer.");
        }

        $permission->update($data);

        return $permission;
    }

    public function changerStatut(Permission $permission, bool $actif): Permission
    {
        $permission->update(['is_active' => $actif]);

        return $permission;
    }

    public function supprimer(Permission $permission): void
    {
        if ($permission->estSysteme()) {
            throw new RegleMetierException("La permission « {$permission->slug} » est utilisée par l'application : elle ne peut pas être supprimée.");
        }

        DB::transaction(function () use ($permission) {
            // Pas de lien fantôme vers une permission supprimée.
            $permission->roles()->detach();
            $permission->delete();
        });
    }
}
