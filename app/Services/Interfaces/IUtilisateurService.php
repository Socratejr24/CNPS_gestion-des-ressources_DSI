<?php

namespace App\Services\Interfaces;

use App\Models\User;
use App\Support\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;

/**
 * Gestion des utilisateurs par l'administrateur (SFD §3).
 */
interface IUtilisateurService
{
    /**
     * Filtres : search, categorie, service_id, is_active, sans_affectation.
     */
    public function lister(int $perPage = Pagination::PAR_PAGE, array $filters = []): LengthAwarePaginator;

    public function charger(User $utilisateur): User;

    /** Création d'un compte local prestataire (RG-08). */
    public function creerPrestataire(array $data): User;

    public function modifier(User $utilisateur, array $data): User;

    public function changerStatut(User $utilisateur, bool $actif): User;

    /** Remplace l'ensemble des rôles fonctionnels de l'utilisateur. */
    public function attribuerRoles(User $utilisateur, array $roleIds): User;

    /**
     * Enregistre une nouvelle photo de profil : recadrée en carré, réduite et réencodée en JPEG
     * (métadonnées supprimées) sur le disque privé. L'ancienne photo est effacée.
     */
    public function changerPhoto(User $utilisateur, UploadedFile $fichier): User;

    /** Retire la photo de profil (retour aux initiales). */
    public function retirerPhoto(User $utilisateur): User;
}
