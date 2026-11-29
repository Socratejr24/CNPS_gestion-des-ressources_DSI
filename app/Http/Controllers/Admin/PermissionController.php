<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PermissionFormRequest;
use App\Models\Permission;
use App\Services\Interfaces\IPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Administration du catalogue des permissions.
 *
 * Les permissions « système » (Permission::SYSTEME) sont identifiées par leur slug
 * dans le code et le seeder : slug figé, suppression interdite.
 */
class PermissionController extends Controller
{
    public function __construct(private IPermissionService $permissions) {}

    public function create(): View
    {
        return view('admin.roles.permission-form', ['permission' => null]);
    }

    public function store(PermissionFormRequest $request): RedirectResponse
    {
        $permission = $this->permissions->creer($request->validated());

        return redirect()->route('admin.roles.index', ['onglet' => 'permissions'])
            ->with('success', "Permission « {$permission->libelle} » créée.");
    }

    public function edit(Permission $permission): View
    {
        return view('admin.roles.permission-form', [
            'permission' => $permission->load(['roles' => fn ($q) => $q->orderBy('libelle')]),
        ]);
    }

    public function update(PermissionFormRequest $request, Permission $permission): RedirectResponse
    {
        $this->permissions->modifier($permission, $request->validated());

        return redirect()->route('admin.roles.index', ['onglet' => 'permissions'])
            ->with('success', 'Permission mise à jour.');
    }

    public function changerStatut(Request $request, Permission $permission): RedirectResponse
    {
        $actif = $request->boolean('is_active');
        $this->permissions->changerStatut($permission, $actif);

        return back()->with('success', $actif ? 'Permission activée.' : 'Permission désactivée.');
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        $this->permissions->supprimer($permission);

        return redirect()->route('admin.roles.index', ['onglet' => 'permissions'])
            ->with('success', "Permission « {$permission->libelle} » supprimée.");
    }
}
