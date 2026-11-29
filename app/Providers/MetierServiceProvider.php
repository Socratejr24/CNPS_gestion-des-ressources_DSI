<?php

namespace App\Providers;

use App\Services\Implementations\DemandeService;
use App\Services\Implementations\OrganisationService;
use App\Services\Implementations\PermissionService;
use App\Services\Implementations\ReferentielService;
use App\Services\Implementations\RoleService;
use App\Services\Implementations\TableauDeBordService;
use App\Services\Implementations\TraitementService;
use App\Services\Implementations\UtilisateurService;
use App\Services\Implementations\ValidationService;
use App\Services\Interfaces\IDemandeService;
use App\Services\Interfaces\IOrganisationService;
use App\Services\Interfaces\IPermissionService;
use App\Services\Interfaces\IReferentielService;
use App\Services\Interfaces\IRoleService;
use App\Services\Interfaces\ITableauDeBordService;
use App\Services\Interfaces\ITraitementService;
use App\Services\Interfaces\IUtilisateurService;
use App\Services\Interfaces\IValidationService;
use Illuminate\Support\ServiceProvider;

/**
 * Liaison des services métier : interface (app/Services/Interfaces) → implémentation
 * (app/Services/Implementations). Tout nouveau service s'ajoute ici.
 */
class MetierServiceProvider extends ServiceProvider
{
    public array $bindings = [
        // Rôles et permissions (SFD §3.3)
        IRoleService::class => RoleService::class,
        IPermissionService::class => PermissionService::class,

        // Organisation et utilisateurs (SFD §2, §3)
        IOrganisationService::class => OrganisationService::class,
        IUtilisateurService::class => UtilisateurService::class,

        // Référentiels : applications, catégories, ressources (SFD §4, §5)
        IReferentielService::class => ReferentielService::class,

        // Demandes et workflow (SFD §6 à §13)
        IDemandeService::class => DemandeService::class,
        IValidationService::class => ValidationService::class,
        ITraitementService::class => TraitementService::class,
        ITableauDeBordService::class => TableauDeBordService::class,
    ];
}
