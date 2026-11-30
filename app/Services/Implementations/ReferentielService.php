<?php

namespace App\Services\Implementations;

use App\Exceptions\RegleMetierException;
use App\Models\Application;
use App\Models\CategorieRessource;
use App\Models\Ressource;
use App\Services\Interfaces\IReferentielService;
use App\Support\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReferentielService implements IReferentielService
{
    // ==================================================================
    // Applications (catalogue commun, alimenté par tous les utilisateurs)
    // ==================================================================

    public function listerApplications(array $filtres = [], int $parPage = Pagination::PAR_PAGE, ?int $auteurId = null): LengthAwarePaginator
    {
        return Application::query()
            ->with('createur')
            ->when($filtres['q'] ?? null, fn (Builder $q, string $terme) => $this->rechercher($q, $terme, ['reference', 'nom', 'description']))
            ->when($filtres['statut'] ?? null, fn (Builder $q, string $statut) => $q->where('is_active', $statut === 'actif'))
            ->when(($filtres['miennes'] ?? false) && $auteurId, fn (Builder $q) => $q->where('created_by', $auteurId))
            ->orderBy('nom')
            ->paginate($parPage)
            ->withQueryString();
    }

    public function creerApplication(array $data): Application
    {
        return Application::create($data + ['is_active' => true])->refresh();
    }

    public function modifierApplication(Application $application, array $data): Application
    {
        unset($data['is_active']); // passe par changerStatutApplication()
        $application->update($data);

        return $application->refresh();
    }

    public function changerStatutApplication(Application $application, bool $actif): Application
    {
        // Les demandes existantes gardent leur application : la désactivation
        // la retire seulement des choix proposés pour les nouvelles demandes.
        $application->update(['is_active' => $actif]);

        return $application->refresh();
    }

    public function applicationsActives(): Collection
    {
        return Application::where('is_active', true)->orderBy('nom')->get();
    }

    // ==================================================================
    // Catégories de ressources
    // ==================================================================

    public function listerCategories(array $filtres = [], int $parPage = Pagination::PAR_PAGE): LengthAwarePaginator
    {
        return CategorieRessource::query()
            ->withCount(['ressources', 'ressources as ressources_actives_count' => fn (Builder $q) => $q->where('is_active', true)])
            ->when($filtres['q'] ?? null, fn (Builder $q, string $terme) => $this->rechercher($q, $terme, ['libelle', 'description']))
            ->when($filtres['statut'] ?? null, fn (Builder $q, string $statut) => $q->where('is_active', $statut === 'actif'))
            ->orderBy('libelle')
            ->paginate($parPage)
            ->withQueryString();
    }

    public function creerCategorie(array $data): CategorieRessource
    {
        return CategorieRessource::create($data + ['is_active' => true])->refresh();
    }

    public function modifierCategorie(CategorieRessource $categorie, array $data): CategorieRessource
    {
        unset($data['is_active']);
        $categorie->update($data);

        return $categorie->refresh();
    }

    public function changerStatutCategorie(CategorieRessource $categorie, bool $actif): CategorieRessource
    {
        if (! $actif && $categorie->ressources()->where('is_active', true)->exists()) {
            throw new RegleMetierException(
                'Impossible de désactiver la catégorie « '.$categorie->libelle.' » : elle contient des ressources actives. '
                .'Désactivez-les ou changez-les de catégorie d\'abord.'
            );
        }

        $categorie->update(['is_active' => $actif]);

        return $categorie->refresh();
    }

    public function categoriesActives(?int $inclure = null): Collection
    {
        return CategorieRessource::query()
            ->where(fn (Builder $q) => $q->where('is_active', true)->when($inclure, fn (Builder $q) => $q->orWhere('id', $inclure)))
            ->orderBy('libelle')
            ->get();
    }

    // ==================================================================
    // Ressources
    // ==================================================================

    public function listerRessources(array $filtres = [], int $parPage = Pagination::PAR_PAGE): LengthAwarePaginator
    {
        return Ressource::query()
            ->with('categorie')
            ->when($filtres['q'] ?? null, fn (Builder $q, string $terme) => $this->rechercher($q, $terme, ['reference', 'designation', 'description']))
            ->when($filtres['categorie_id'] ?? null, fn (Builder $q, $id) => $q->where('categorie_id', $id))
            ->when($filtres['statut'] ?? null, fn (Builder $q, string $statut) => $q->where('is_active', $statut === 'actif'))
            ->orderBy(CategorieRessource::select('libelle')->whereColumn('categories_ressources.id', 'ressources.categorie_id'))
            ->orderBy('designation')
            ->paginate($parPage)
            ->withQueryString();
    }

    public function creerRessource(array $data): Ressource
    {
        $this->exigerCategorieActive($data['categorie_id'] ?? null);

        return Ressource::create($data + ['is_active' => true])->refresh();
    }

    public function modifierRessource(Ressource $ressource, array $data): Ressource
    {
        unset($data['is_active']);

        if (isset($data['categorie_id']) && (int) $data['categorie_id'] !== $ressource->categorie_id) {
            $this->exigerCategorieActive($data['categorie_id']);
        }

        $ressource->update($data);

        return $ressource->refresh();
    }

    public function changerStatutRessource(Ressource $ressource, bool $actif): Ressource
    {
        if ($actif && $ressource->categorie && ! $ressource->categorie->is_active) {
            throw new RegleMetierException("Réactivez d'abord la catégorie « {$ressource->categorie->libelle} ».");
        }

        $ressource->update(['is_active' => $actif]);

        return $ressource->refresh();
    }

    public function ressourcesActives(): Collection
    {
        return Ressource::with('categorie')
            ->where('is_active', true)
            ->get()
            ->sortBy(fn (Ressource $r) => [$r->libelleCategorie(), $r->designation])
            ->values();
    }

    // ==================================================================

    private function exigerCategorieActive($id): void
    {
        if (! $id || ! CategorieRessource::whereKey($id)->where('is_active', true)->exists()) {
            throw new RegleMetierException('Choisissez une catégorie active.');
        }
    }

    private function rechercher(Builder $requete, string $terme, array $colonnes): Builder
    {
        $motif = '%'.$terme.'%';

        return $requete->where(function (Builder $q) use ($colonnes, $motif) {
            foreach ($colonnes as $colonne) {
                $q->orWhere($colonne, 'LIKE', $motif);
            }
        });
    }
}
