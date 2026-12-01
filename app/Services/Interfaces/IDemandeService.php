<?php

namespace App\Services\Interfaces;

use App\Models\Demande;
use App\Models\User;
use App\Support\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cycle de vie des demandes côté demandeur (SFD §6 et §7.1).
 *
 * Données attendues par creer() / modifier() :
 *   objet, description, informations_complementaires, application_id,
 *   destination_type, destination_{departement|service|utilisateur}_id,
 *   lignes : [ ['ressource_id' => int, 'quantite' => int], ... ]
 */
interface IDemandeService
{
    /** Filtres : q (référence ou objet), statut. */
    public function listerPourDemandeur(User $demandeur, array $filtres = [], int $parPage = Pagination::PAR_PAGE): LengthAwarePaginator;

    /**
     * Toutes les demandes soumises, pour l'administrateur (SFD §3.3.1). Brouillons exclus.
     * Filtres : q, etat (EN_COURS | TERMINEES | code de statut), departement_id (du demandeur),
     * destination_type, du, au (date de soumission, AAAA-MM-JJ).
     */
    public function rechercherPourAdministration(array $filtres = []): Builder;

    /** @return array{total:int, brouillons:int, validation:int, action:int, cloturees:int} */
    public function compteursDemandeur(User $demandeur): array;

    /** Crée la demande au statut BROUILLON (SFD §6.2). */
    public function creer(User $demandeur, array $data): Demande;

    /** Modifie un brouillon (SFD §6.4). */
    public function modifier(Demande $demande, array $data, User $auteur): Demande;

    /** Supprime un brouillon (SFD §6.4). */
    public function supprimer(Demande $demande): void;

    /** Soumet un brouillon et l'engage dans le circuit de validation (SFD §7, §11.2). */
    public function soumettre(Demande $demande, User $auteur): Demande;

    /** Réponse du demandeur à une demande d'informations : retour à l'étape concernée (RG-25, RG-26). */
    public function repondreAuComplement(Demande $demande, User $demandeur, string $reponse): Demande;

    /**
     * Le demandeur modifie sa demande puis la renvoie, en réponse à une demande d'informations :
     * mêmes contrôles qu'à la soumission, modification tracée, retour à l'étape concernée.
     */
    public function completer(Demande $demande, User $demandeur, array $data, string $reponse): Demande;

    /** Destination modifiable au complément : seulement si la question vient du N+1 ou du N+2. */
    public function destinationModifiableAuComplement(Demande $demande): bool;

    /** Confirme la bonne réception : clôture de la demande (RG-28, SFD §9.1, §9.4). */
    public function confirmerReception(Demande $demande, User $demandeur, ?string $commentaire = null): Demande;

    /**
     * Signale une anomalie de réception (RG-29, SFD §9.2).
     * $lignes : [ligne_id => quantite_concernee] pour les ressources concernées.
     */
    public function signalerAnomalie(Demande $demande, User $demandeur, string $nature, array $lignes, string $description): Demande;
}
