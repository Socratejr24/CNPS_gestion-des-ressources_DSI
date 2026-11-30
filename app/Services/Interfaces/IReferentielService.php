<?php

namespace App\Services\Interfaces;

use App\Models\Application;
use App\Models\CategorieRessource;
use App\Models\Ressource;
use App\Support\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Référentiels des demandes (SFD §4 et §5).
 *
 * Applications : gérées par tous les utilisateurs connectés (catalogue commun).
 * Catégories et ressources : gérées par l'administrateur.
 */
interface IReferentielService
{
    // Applications ------------------------------------------------------

    /** Filtres : q (recherche), statut (actif|inactif), miennes (bool, créées par $auteurId). */
    public function listerApplications(array $filtres = [], int $parPage = Pagination::PAR_PAGE, ?int $auteurId = null): LengthAwarePaginator;

    public function creerApplication(array $data): Application;

    public function modifierApplication(Application $application, array $data): Application;

    public function changerStatutApplication(Application $application, bool $actif): Application;

    /** Applications proposées dans le formulaire de demande. */
    public function applicationsActives(): Collection;

    // Catégories de ressources -----------------------------------------

    /** Filtres : q (recherche), statut (actif|inactif). */
    public function listerCategories(array $filtres = [], int $parPage = Pagination::PAR_PAGE): LengthAwarePaginator;

    public function creerCategorie(array $data): CategorieRessource;

    public function modifierCategorie(CategorieRessource $categorie, array $data): CategorieRessource;

    public function changerStatutCategorie(CategorieRessource $categorie, bool $actif): CategorieRessource;

    /** Catégories proposées dans le formulaire de ressource (actives, plus l'actuelle si elle est désactivée). */
    public function categoriesActives(?int $inclure = null): Collection;

    // Ressources --------------------------------------------------------

    /** Filtres : q (recherche), categorie_id, statut (actif|inactif). */
    public function listerRessources(array $filtres = [], int $parPage = Pagination::PAR_PAGE): LengthAwarePaginator;

    public function creerRessource(array $data): Ressource;

    public function modifierRessource(Ressource $ressource, array $data): Ressource;

    public function changerStatutRessource(Ressource $ressource, bool $actif): Ressource;

    /** Ressources proposées dans le formulaire de demande (catégorie chargée, triées par catégorie). */
    public function ressourcesActives(): Collection;
}
