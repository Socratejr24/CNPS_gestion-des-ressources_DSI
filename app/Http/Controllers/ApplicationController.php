<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApplicationRequest;
use App\Models\Application;
use App\Services\Interfaces\IReferentielService;
use App\Support\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Applications (SFD §4) : catalogue commun, ouvert à tous les utilisateurs connectés.
 * Droits détaillés dans ApplicationPolicy. Pas de suppression : désactivation (administrateur).
 */
class ApplicationController extends Controller
{
    public function __construct(private IReferentielService $referentiels) {}

    public function index(Request $request): View
    {
        $utilisateur = $request->user();
        $filtres = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'statut' => ['nullable', Rule::in(['actif', 'inactif'])],
            'miennes' => ['nullable', 'boolean'],
        ]);

        // Les applications désactivées ne sont listées que pour l'administrateur.
        if (! $utilisateur->estAdministrateur()) {
            $filtres['statut'] = 'actif';
        }

        return view('applications.index', [
            'applications' => $this->referentiels->listerApplications($filtres, Pagination::PAR_PAGE, $utilisateur->id),
            'filtres' => $filtres,
            'estAdmin' => $utilisateur->estAdministrateur(),
            'compteurs' => [
                'total' => Application::where('is_active', true)->count(),
                'miennes' => Application::where('created_by', $utilisateur->id)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Application::class);

        return view('applications.form', ['application' => null]);
    }

    /** Création depuis la page, ou en JSON depuis le formulaire de demande (fenêtre « Nouvelle application »). */
    public function store(ApplicationRequest $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Application::class);
        $application = $this->referentiels->creerApplication($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $application->id,
                'nom' => $application->nom,
                'reference' => $application->reference,
            ], 201);
        }

        return redirect()->route('applications.index')
            ->with('success', "Application « {$application->nom} » ajoutée au catalogue.");
    }

    public function edit(Application $application): View
    {
        Gate::authorize('update', $application);

        return view('applications.form', ['application' => $application->load('createur')]);
    }

    public function update(ApplicationRequest $request, Application $application): RedirectResponse
    {
        Gate::authorize('update', $application);
        $this->referentiels->modifierApplication($application, $request->validated());

        return redirect()->route('applications.index')->with('success', 'Application mise à jour.');
    }

    public function changerStatut(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('changerStatut', $application);
        $actif = $request->boolean('is_active');
        $this->referentiels->changerStatutApplication($application, $actif);

        return back()->with('success', $actif ? 'Application activée.' : 'Application désactivée.');
    }
}
