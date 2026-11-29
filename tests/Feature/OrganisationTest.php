<?php

namespace Tests\Feature;

use App\Exceptions\RegleMetierException;
use App\Models\Departement;
use App\Models\Role;
use App\Models\Service;
use App\Models\Structure;
use App\Models\User;
use App\Services\Interfaces\IOrganisationService;
use App\Services\Interfaces\IUtilisateurService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OrganisationDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Règles de gestion de l'organisation et des utilisateurs (SFD §2, §3), vérifiées au niveau
 * des services. Les écrans sont couverts par AdministrationOrganisationTest et
 * AdministrationUtilisateursTest.
 */
class OrganisationTest extends TestCase
{
    use RefreshDatabase;

    private function organisation(): IOrganisationService
    {
        return app(IOrganisationService::class);
    }

    private function utilisateurs(): IUtilisateurService
    {
        return app(IUtilisateurService::class);
    }

    private function utilisateurDans(Service $service, array $attributs = []): User
    {
        return User::factory()->create($attributs + ['service_id' => $service->id]);
    }

    /** Exécute $action et vérifie qu'elle viole une règle de gestion. */
    private function assertRegleViolee(callable $action, ?string $extrait = null): void
    {
        try {
            $action();
            $this->fail('Règle de gestion non appliquée.');
        } catch (RegleMetierException $e) {
            $this->addToAssertionCount(1);
            if ($extrait !== null) {
                $this->assertStringContainsString($extrait, $e->getMessage());
            }
        }
    }

    // ------------------------------------------------------------------
    // Hiérarchie et désactivation (SFD §2.2)
    // ------------------------------------------------------------------

    public function test_creation_hierarchie_complete(): void
    {
        $structure = $this->organisation()->creerStructure(['code' => 'DSI', 'libelle' => 'DSI']);
        $departement = $this->organisation()->creerDepartement(['structure_id' => $structure->id, 'code' => 'DEV', 'libelle' => 'Développement']);
        $service = $this->organisation()->creerService(['departement_id' => $departement->id, 'code' => 'DEV-IT', 'libelle' => 'Dev IT']);

        $this->assertTrue($structure->is_active);
        $this->assertTrue($service->departement->structure->is($structure));
    }

    public function test_impossible_de_creer_sous_une_entite_desactivee(): void
    {
        $departement = Departement::factory()->inactive()->create();

        $this->assertRegleViolee(fn () => $this->organisation()->creerService([
            'departement_id' => $departement->id, 'code' => 'X', 'libelle' => 'X',
        ]));
    }

    public function test_desactivation_refusee_si_enfants_actifs(): void
    {
        $service = Service::factory()->create();

        $this->assertRegleViolee(fn () => $this->organisation()->changerStatutDepartement($service->departement, false));

        $this->assertFalse($this->organisation()->changerStatutService($service, false)->is_active);
        $this->assertFalse($this->organisation()->changerStatutDepartement($service->departement->refresh(), false)->is_active);
    }

    public function test_desactivation_service_refusee_si_utilisateurs_actifs(): void
    {
        $service = Service::factory()->create();
        $this->utilisateurDans($service);

        $this->assertRegleViolee(fn () => $this->organisation()->changerStatutService($service, false));
    }

    public function test_reactivation_refusee_si_parent_inactif(): void
    {
        $departement = Departement::factory()->inactive()->create();
        $service = Service::factory()->inactive()->create(['departement_id' => $departement->id]);

        $this->assertRegleViolee(fn () => $this->organisation()->changerStatutService($service, true));
    }

    public function test_pas_de_route_de_suppression(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['libelle' => Role::ADMINISTRATEUR]));
        $service = Service::factory()->create();

        $this->actingAs($admin)->delete("/admin/organisation/services/{$service->id}")->assertStatus(405);
        $this->actingAs($admin)->delete("/admin/organisation/structures/{$service->departement->structure_id}")->assertStatus(405);
    }

    // ------------------------------------------------------------------
    // Responsables hiérarchiques (RG-06, RG-15, RG-16)
    // ------------------------------------------------------------------

    public function test_designation_chef_de_service(): void
    {
        $service = Service::factory()->create();
        $chef = $this->utilisateurDans($service);

        $this->assertTrue($this->organisation()->designerChef($service, $chef)->chef->is($chef));
        $this->assertTrue($chef->fresh()->estChefDeSonService());
    }

    public function test_chef_doit_appartenir_au_service(): void
    {
        $service = Service::factory()->create();
        $autre = $this->utilisateurDans(Service::factory()->create());

        $this->assertRegleViolee(fn () => $this->organisation()->designerChef($service, $autre));
    }

    public function test_chef_doit_etre_actif(): void
    {
        $service = Service::factory()->create();
        $inactif = $this->utilisateurDans($service, ['is_active' => false]);

        $this->assertRegleViolee(fn () => $this->organisation()->designerChef($service, $inactif));
    }

    public function test_retrait_du_chef(): void
    {
        $service = Service::factory()->create();
        $service->forceFill(['chef_id' => $this->utilisateurDans($service)->id])->save();

        $this->assertNull($this->organisation()->designerChef($service, null)->chef);
    }

    public function test_responsable_de_departement_sans_service(): void
    {
        $service = Service::factory()->create();
        $membre = $this->utilisateurDans($service);
        $sansService = User::factory()->create(['service_id' => null]);

        // Un utilisateur rattaché à un service ne peut pas être N+2.
        $this->assertRegleViolee(fn () => $this->organisation()->designerResponsable($service->departement, $membre));

        $departement = $this->organisation()->designerResponsable($service->departement, $sansService);
        $this->assertTrue($departement->responsable->is($sansService));

        $responsable = $sansService->fresh();
        $this->assertTrue($responsable->estResponsableDeSonDepartement());
        $this->assertTrue($responsable->aUneAffectation());
        $this->assertTrue($responsable->departement()->is($service->departement));
        $this->assertNull($responsable->service_id);
    }

    public function test_un_responsable_ne_dirige_qu_un_seul_departement(): void
    {
        $responsable = User::factory()->create(['service_id' => null]);
        Departement::factory()->create(['responsable_id' => $responsable->id]);
        $autre = Departement::factory()->create();

        $this->assertRegleViolee(fn () => $this->organisation()->designerResponsable($autre, $responsable));
    }

    public function test_n1_et_n2_du_demandeur_sont_deduits_de_son_service(): void
    {
        $service = Service::factory()->create();
        $chef = $this->utilisateurDans($service);
        $responsable = User::factory()->create(['service_id' => null]);
        $agent = $this->utilisateurDans($service);
        $service->forceFill(['chef_id' => $chef->id])->save();
        $service->departement->forceFill(['responsable_id' => $responsable->id])->save();

        $agent->refresh();
        $this->assertTrue($agent->chefDeService()->is($chef));
        $this->assertTrue($agent->responsableDepartement()->is($responsable));
        $this->assertTrue($agent->structure()->is($service->departement->structure));
    }

    // ------------------------------------------------------------------
    // Affectations (RG-03, RG-11)
    // ------------------------------------------------------------------

    public function test_affectation_utilisateur(): void
    {
        $user = User::factory()->create();
        $service = Service::factory()->create();
        $this->assertFalse($user->aUneAffectation());

        $affecte = $this->organisation()->affecterUtilisateur($user, $service);

        $this->assertTrue($affecte->aUneAffectation());
        $this->assertSame($service->id, $affecte->service_id);
        $this->assertTrue($affecte->departement()->is($service->departement));
    }

    public function test_service_id_non_assignable_via_modification(): void
    {
        $user = User::factory()->create();
        $service = Service::factory()->create();

        $this->utilisateurs()->modifier($user, ['service_id' => $service->id, 'nom' => 'X']);

        $this->assertSame('X', $user->fresh()->nom);
        $this->assertNull($user->fresh()->service_id);
    }

    public function test_affectation_a_un_service_inactif_refusee(): void
    {
        $user = User::factory()->create();
        $service = Service::factory()->inactive()->create();

        $this->assertRegleViolee(fn () => $this->organisation()->affecterUtilisateur($user, $service));
    }

    public function test_changement_de_service_refuse_pour_un_chef(): void
    {
        $service = Service::factory()->create();
        $chef = $this->utilisateurDans($service);
        $service->forceFill(['chef_id' => $chef->id])->save();

        $this->assertRegleViolee(fn () => $this->organisation()->affecterUtilisateur($chef, Service::factory()->create()));
    }

    public function test_affectation_a_un_service_refusee_pour_un_responsable_de_departement(): void
    {
        $service = Service::factory()->create();
        $responsable = User::factory()->create(['service_id' => null]);
        $service->departement->forceFill(['responsable_id' => $responsable->id])->save();

        $this->assertRegleViolee(fn () => $this->organisation()->affecterUtilisateur($responsable, $service));
        $this->assertNull($responsable->fresh()->service_id);
    }

    // ------------------------------------------------------------------
    // Utilisateurs & rôles (SFD §3)
    // ------------------------------------------------------------------

    public function test_creation_prestataire(): void
    {
        $prestataire = $this->utilisateurs()->creerPrestataire([
            'nom' => 'Issa', 'prenom' => 'Bamba', 'email' => 'b@ex.ci', 'password' => 'secret123',
        ]);

        $this->assertSame('PRESTATAIRE', $prestataire->categorie->value);
        $this->assertArrayNotHasKey('password', $prestataire->toArray());
        $this->assertNotSame('secret123', $prestataire->getAttributes()['password']);
    }

    public function test_desactivation_refusee_pour_un_responsable(): void
    {
        $service = Service::factory()->create();
        $chef = $this->utilisateurDans($service);
        $service->forceFill(['chef_id' => $chef->id])->save();

        $this->assertRegleViolee(fn () => $this->utilisateurs()->changerStatut($chef, false));
    }

    public function test_attribution_des_roles(): void
    {
        $user = User::factory()->create();
        $demandeur = Role::create(['libelle' => Role::DEMANDEUR]);
        $receveur = Role::create(['libelle' => Role::RECEVEUR]);
        $inactif = Role::create(['libelle' => 'Ancien', 'is_active' => false]);

        $this->assertCount(2, $this->utilisateurs()->attribuerRoles($user, [$demandeur->id, $receveur->id])->roles);
        $this->assertTrue($user->fresh()->hasRole(Role::RECEVEUR));

        $this->assertRegleViolee(fn () => $this->utilisateurs()->attribuerRoles($user, [$inactif->id]));

        $this->assertCount(1, $this->utilisateurs()->attribuerRoles($user, [$demandeur->id])->roles);
    }

    public function test_seeder_de_demo(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(OrganisationDemoSeeder::class);
        $this->seed(OrganisationDemoSeeder::class); // idempotent

        $kouassi = User::where('email', 'kouassi.adou@cnps.ci')->first();
        $this->assertSame('koffi.aya@cnps.ci', $kouassi->chefDeService()->email);
        $this->assertSame('konan.yao@cnps.ci', $kouassi->responsableDepartement()->email);
        $this->assertNull(User::where('email', 'konan.yao@cnps.ci')->first()->service_id);
        $this->assertTrue(User::where('email', 'admin@cnps.ci')->first()->estAdministrateur());
        $this->assertSame(1, Structure::where('code', 'DSI')->count());
    }
}
