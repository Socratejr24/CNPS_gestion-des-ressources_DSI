<?php

namespace App\Models;

use App\Enums\CategorieUtilisateur;
use App\Traits\HasAuditFields;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasAuditFields, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'utilisateurs';

    /**
     * service_id n'est volontairement pas assignable en masse :
     * seul l'administrateur affecte un utilisateur (RG-06), via OrganisationService.
     */
    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'password',
        'matricule',
        'identifiant',
        'fonction',
        'categorie',
        'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = [
        'categorie' => 'AGENT',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'categorie' => CategorieUtilisateur::class,
        ];
    }

    // ------------------------------------------------------------------
    // Relations
    // ------------------------------------------------------------------

    /** Service principal (RG-03). */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'utilisateurs_roles', 'utilisateur_id', 'role_id')
            ->withTimestamps();
    }

    /**
     * Département dont l'utilisateur est le responsable (N+2).
     * Le responsable est rattaché directement à son département, sans service.
     */
    public function departementDirige(): HasOne
    {
        return $this->hasOne(Departement::class, 'responsable_id');
    }

    /** Services dont l'utilisateur est le chef (N+1). */
    public function servicesDiriges(): HasMany
    {
        return $this->hasMany(Service::class, 'chef_id');
    }

    // ------------------------------------------------------------------
    // Organisation (RG-04 : département et structure déduits du service,
    // ou du département dirigé pour un responsable N+2)
    // ------------------------------------------------------------------

    /** Rattaché à un service, ou responsable (N+2) d'un département. */
    public function aUneAffectation(): bool
    {
        // Relation mise en cache sur l'instance : une seule requête par requête HTTP
        // pour l'utilisateur connecté (middleware, menu, pages).
        return $this->service_id !== null || $this->departementDirige !== null;
    }

    /** Requête : utilisateurs sans aucun rattachement (ni service, ni département dirigé). */
    public function scopeSansAffectation(Builder $requete): Builder
    {
        return $requete->whereNull('service_id')->whereDoesntHave('departementDirige');
    }

    /**
     * Accès aux fonctionnalités métier (RG-11). L'administrateur en est dispensé :
     * c'est lui qui crée l'organisation et affecte les utilisateurs.
     */
    public function peutAccederAuMetier(): bool
    {
        return $this->aUneAffectation() || $this->estAdministrateur();
    }

    public function departement(): ?Departement
    {
        return $this->service?->departement ?? $this->departementDirige;
    }

    public function structure(): ?Structure
    {
        return $this->departement()?->structure;
    }

    /** Le N+1 du demandeur (RG-15). */
    public function chefDeService(): ?User
    {
        return $this->service?->chef;
    }

    /** Le N+2 du demandeur (RG-16). */
    public function responsableDepartement(): ?User
    {
        return $this->departement()?->responsable;
    }

    public function estChefDeSonService(): bool
    {
        return $this->service !== null && $this->service->chef_id === $this->id;
    }

    /**
     * Vrai si l'utilisateur porte une responsabilité de validation (N+1 ou N+2).
     */
    public function estValidateur(): bool
    {
        // Relations mises en cache sur l'instance (appelée par le menu, le tableau de bord
        // et la page d'une demande pour l'utilisateur connecté).
        return $this->departementDirige !== null || $this->servicesDiriges->isNotEmpty();
    }

    public function estResponsableDeSonDepartement(): bool
    {
        return $this->departementDirige !== null;
    }

    // ------------------------------------------------------------------
    // Rôles fonctionnels (SFD §3.3)
    // ------------------------------------------------------------------

    public function hasRole(string $libelle): bool
    {
        return $this->roles->contains(fn (Role $role) => $role->is_active && $role->libelle === $libelle);
    }

    public function hasAnyRole(string ...$libelles): bool
    {
        return collect($libelles)->contains(fn (string $libelle) => $this->hasRole($libelle));
    }

    /**
     * Permission (slug) accordée par l'un des rôles actifs de l'utilisateur.
     */
    public function hasPermission(string $slug): bool
    {
        $this->loadMissing('roles.permissions');

        return $this->roles
            ->where('is_active', true)
            ->flatMap->permissions
            ->contains(fn (Permission $p) => $p->is_active && $p->slug === $slug);
    }

    public function estAdministrateur(): bool
    {
        return $this->hasRole(Role::ADMINISTRATEUR);
    }

    public function nomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    /** Deux initiales (prénom, nom), affichées quand il n'y a pas de photo. */
    public function initiales(): string
    {
        return mb_strtoupper(mb_substr((string) $this->prenom, 0, 1).mb_substr((string) $this->nom, 0, 1));
    }

    /**
     * Adresse de la photo de profil, ou null. Le paramètre « v » change à chaque nouvelle
     * photo : le navigateur peut la garder en cache sans afficher une ancienne version.
     */
    public function photoUrl(): ?string
    {
        if (blank($this->photo)) {
            return null;
        }

        return route('utilisateurs.photo', ['utilisateur' => $this->id, 'v' => substr(md5($this->photo), 0, 8)]);
    }
}
