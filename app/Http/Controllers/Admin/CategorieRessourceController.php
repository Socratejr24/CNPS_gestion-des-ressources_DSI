<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategorieRessourceRequest;
use App\Models\CategorieRessource;
use App\Services\Interfaces\IReferentielService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Catégories de ressources (Administrateur). Pas de suppression : désactivation.
 */
class CategorieRessourceController extends Controller
{
    public function __construct(private IReferentielService $referentiels) {}

    public function index(Request $request): View
    {
        $filtres = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'statut' => ['nullable', Rule::in(['actif', 'inactif'])],
        ]);

        return view('admin.categories.index', [
            'categories' => $this->referentiels->listerCategories($filtres),
            'filtres' => $filtres,
            'compteurs' => [
                'total' => CategorieRessource::count(),
                'actives' => CategorieRessource::where('is_active', true)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['categorie' => null]);
    }

    public function store(CategorieRessourceRequest $request): RedirectResponse
    {
        $categorie = $this->referentiels->creerCategorie($request->validated());

        return redirect()->route('admin.categories.index')->with('success', "Catégorie « {$categorie->libelle} » créée.");
    }

    public function edit(CategorieRessource $categorie): View
    {
        return view('admin.categories.form', ['categorie' => $categorie->loadCount('ressources')]);
    }

    public function update(CategorieRessourceRequest $request, CategorieRessource $categorie): RedirectResponse
    {
        $this->referentiels->modifierCategorie($categorie, $request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Catégorie mise à jour.');
    }

    public function changerStatut(Request $request, CategorieRessource $categorie): RedirectResponse
    {
        $actif = $request->boolean('is_active');
        $this->referentiels->changerStatutCategorie($categorie, $actif);

        return back()->with('success', $actif ? 'Catégorie activée.' : 'Catégorie désactivée.');
    }
}
