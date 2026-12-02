<?php

namespace App\Services\Implementations;

use App\Enums\CategorieUtilisateur;
use App\Exceptions\RegleMetierException;
use App\Models\Departement;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Services\Interfaces\IUtilisateurService;
use App\Support\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UtilisateurService implements IUtilisateurService
{
    private const RELATIONS = ['service.departement.structure', 'departementDirige.structure', 'roles'];

    public function lister(int $perPage = Pagination::PAR_PAGE, array $filters = []): LengthAwarePaginator
    {
        return User::query()
            ->with(self::RELATIONS)
            ->when($filters['search'] ?? null, function ($q, string $search) {
                $term = '%'.$search.'%';
                $q->where(fn ($q) => $q->where('nom', 'LIKE', $term)
                    ->orWhere('prenom', 'LIKE', $term)
                    ->orWhere('email', 'LIKE', $term)
                    ->orWhere('matricule', 'LIKE', $term)
                    ->orWhere('identifiant', 'LIKE', $term));
            })
            ->when($filters['categorie'] ?? null, fn ($q, $c) => $q->where('categorie', $c))
            ->when($filters['service_id'] ?? null, fn ($q, $id) => $q->where('service_id', $id))
            ->when(isset($filters['is_active']), fn ($q) => $q->where('is_active', (bool) $filters['is_active']))
            ->when($filters['sans_affectation'] ?? false, fn ($q) => $q->sansAffectation())
            ->orderBy('nom')
            ->orderBy('prenom')
            ->paginate($perPage);
    }

    public function charger(User $utilisateur): User
    {
        return $utilisateur->load(self::RELATIONS);
    }

    public function creerPrestataire(array $data): User
    {
        $data['categorie'] = CategorieUtilisateur::PRESTATAIRE;

        return User::create($data)->refresh()->load(self::RELATIONS);
    }

    public function modifier(User $utilisateur, array $data): User
    {
        // Statut, affectation et rôles passent par des opérations dédiées.
        unset($data['is_active'], $data['categorie']);

        // Les agents s'authentifient via LDAP : pas de mot de passe local.
        if ($utilisateur->categorie === CategorieUtilisateur::AGENT) {
            unset($data['password']);
        }

        if (array_key_exists('password', $data) && blank($data['password'])) {
            unset($data['password']);
        }

        $utilisateur->update($data);

        return $utilisateur->refresh()->load(self::RELATIONS);
    }

    public function changerStatut(User $utilisateur, bool $actif): User
    {
        if (! $actif) {
            $responsabilites = collect()
                ->merge(Service::where('chef_id', $utilisateur->id)->pluck('libelle')
                    ->map(fn ($l) => "chef du service « {$l} »"))
                ->merge(Departement::where('responsable_id', $utilisateur->id)->pluck('libelle')
                    ->map(fn ($l) => "responsable du département « {$l} »"));

            if ($responsabilites->isNotEmpty()) {
                throw new RegleMetierException(
                    'Impossible de désactiver ce compte : l\'utilisateur est '
                    .$responsabilites->implode(', ')
                    .'. Désignez d\'abord un remplaçant.'
                );
            }
        }

        $utilisateur->update(['is_active' => $actif]);

        return $utilisateur->refresh()->load(self::RELATIONS);
    }

    public function attribuerRoles(User $utilisateur, array $roleIds): User
    {
        $roleIds = array_values(array_unique(array_map('intval', $roleIds)));

        $rolesActifs = Role::whereIn('id', $roleIds)->where('is_active', true)->pluck('id')->all();
        $invalides = array_diff($roleIds, $rolesActifs);

        if ($invalides !== []) {
            throw new RegleMetierException(
                'Rôles inexistants ou désactivés : '.implode(', ', $invalides).'.'
            );
        }

        $utilisateur->roles()->sync($rolesActifs);

        return $utilisateur->refresh()->load(self::RELATIONS);
    }

    // ------------------------------------------------------------------
    // Photo de profil
    // ------------------------------------------------------------------

    /** Côté du carré enregistré (pixels) : assez net pour l'avatar du profil, léger. */
    private const PHOTO_COTE = 320;

    private const PHOTO_DOSSIER = 'photos-profil';

    public function changerPhoto(User $utilisateur, UploadedFile $fichier): User
    {
        if (! $this->traitementImageDisponible()) {
            // Configuration du serveur, pas une erreur de l'utilisateur : message clair et trace pour l'exploitant.
            Log::error('Photo de profil : extension PHP « gd » non activée. Activer « extension=gd » dans php.ini, puis relancer PHP.');

            throw new RegleMetierException('La photo ne peut pas être traitée : le serveur n\'a pas l\'extension PHP « GD ». Prévenez l\'administrateur de l\'application.');
        }

        $source = @imagecreatefromstring((string) file_get_contents($fichier->getRealPath()));
        if ($source === false) {
            throw new RegleMetierException('Le fichier n\'est pas une image lisible. Choisissez une photo JPEG, PNG ou WebP.');
        }

        // Recadrage carré centré, puis réduction : le visage reste au centre de l'avatar rond.
        $largeur = imagesx($source);
        $hauteur = imagesy($source);
        $cote = min($largeur, $hauteur);
        $photo = imagecreatetruecolor(self::PHOTO_COTE, self::PHOTO_COTE);
        imagefill($photo, 0, 0, imagecolorallocate($photo, 255, 255, 255)); // fond blanc pour la transparence PNG
        imagecopyresampled($photo, $source, 0, 0, intdiv($largeur - $cote, 2), intdiv($hauteur - $cote, 2),
            self::PHOTO_COTE, self::PHOTO_COTE, $cote, $cote);

        // Réencodage JPEG : supprime les métadonnées (position GPS…) et tout contenu caché du fichier envoyé.
        ob_start();
        imagejpeg($photo, null, 86);
        $contenu = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($photo);

        $chemin = self::PHOTO_DOSSIER.'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($chemin, $contenu);

        $ancienne = $utilisateur->photo;
        $utilisateur->forceFill(['photo' => $chemin])->save();

        if ($ancienne && $ancienne !== $chemin) {
            Storage::disk('local')->delete($ancienne);
        }

        return $utilisateur;
    }

    /** Extension GD (recadrage et réencodage des photos), déclarée dans composer.json (ext-gd). */
    protected function traitementImageDisponible(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring');
    }

    public function retirerPhoto(User $utilisateur): User
    {
        if ($utilisateur->photo) {
            Storage::disk('local')->delete($utilisateur->photo);
            $utilisateur->forceFill(['photo' => null])->save();
        }

        return $utilisateur;
    }
}
