<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleFormRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Interfaces\IRoleService;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Administration des rôles fonctionnels (SFD §3.3) et de leurs permissions.
 *
 * Les rôles « système » (Role::SYSTEME) sont référencés par le code :
 * ils ne peuvent être ni renommés, ni désactivés, ni supprimés.
 */
class RoleController extends Controller
{
    public function __construct(private IRoleService $roles) {}

    public function index(Request $request): View
    {
        return view('admin.roles.index', [
            // Deux listes paginées indépendamment sur la même page (un paramètre de page chacune).
            'roles' => Role::withCount(['utilisateurs', 'permissions'])->orderBy('libelle')
                ->paginate(Pagination::PAR_PAGE, ['*'], 'page_roles')->appends(['onglet' => 'roles']),
            'permissions' => Permission::withCount('roles')->orderBy('slug')
                ->paginate(Pagination::PAR_PAGE, ['*'], 'page_permissions')->appends(['onglet' => 'permissions']),
            'onglet' => $request->query('onglet') === 'permissions' ? 'permissions' : 'roles',
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.role-form', ['role' => null, 'permissions' => collect()]);
    }

    public function store(RoleFormRequest $request): RedirectResponse
    {
        $role = $this->roles->creer($request->validated());

        return redirect()->route('admin.roles.edit', $role)
            ->with('success', "Rôle « {$role->libelle} » créé. Choisissez maintenant ses permissions.");
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.role-form', [
            'role' => $role->load('permissions')->loadCount('utilisateurs'),
            'permissions' => Permission::orderBy('slug')->get(),
        ]);
    }

    public function update(RoleFormRequest $request, Role $role): RedirectResponse
    {
        $this->roles->modifier($role, $request->validated());

        return back()->with('success', 'Rôle mis à jour.');
    }

    public function permissions(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'distinct'],
        ]);

        $this->roles->synchroniserPermissions($role, $validated['permission_ids'] ?? []);

        return back()->with('success', 'Permissions du rôle mises à jour.');
    }

    public function changerStatut(Request $request, Role $role): RedirectResponse
    {
        $actif = $request->boolean('is_active');
        $this->roles->changerStatut($role, $actif);

        return back()->with('success', $actif ? 'Rôle activé.' : 'Rôle désactivé.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->roles->supprimer($role);

        return redirect()->route('admin.roles.index')->with('success', "Rôle « {$role->libelle} » supprimé.");
    }
}
