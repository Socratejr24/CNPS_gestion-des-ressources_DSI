<?php

namespace Tests\Feature;

use App\Enums\CategorieUtilisateur;
use App\Models\Application;
use App\Models\CategorieRessource;
use App\Models\Ressource;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\ReferentielDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministrationReferentielsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->create(['categorie' => CategorieUtilisateur::PRESTATAIRE]);
        $this->admin->roles()->attach(Role::create(['libelle' => Role::ADMINISTRATEUR]));
    }

    private function admin()
    {
        return $this->actingAs($this->admin);
    }

    private function agent(): User
    {
        return User::factory()->create(['service_id' => Service::factory()->create()->id]);
    }

    public function test_administration_reservee_a_l_administrateur(): void
    {
        $this->get('/applications')->assertRedirect('/login');

        $agent = $this->agent();
        $this->actingAs($agent)->get('/admin/ressources')->assertForbidden();
        $this->actingAs($agent)->get('/admin/categories')->assertForbidden();
        $this->actingAs($agent)->post('/admin/ressources', ['designation' => 'X'])->assertForbidden();
        $this->actingAs($agent)->post('/admin/categories', ['libelle' => 'X'])->assertForbidden();
    }

    public function test_liens_dans_la_sidebar(): void
    {
        $this->admin()->get('/admin/utilisateurs')->assertOk()
            ->assertSee(route('applications.index'))
            ->assertSee(route('admin.categories.index'))
            ->assertSee(route('admin.ressources.index'))
            ->assertSee('Catégories de ressources');

        // Un agent voit les applications mais pas l'administration ni la validation.
        $this->actingAs($this->agent())->get('/applications')->assertOk()
            ->assertSee(route('applications.index'))
            ->assertDontSee(route('admin.ressources.index'))
            ->assertDontSee('Demandes à valider')
            ->assertDontSee('Demandes reçues');
    }

    // ------------------------------------------------------------------
    // Applications (ouvertes à tous)
    // ------------------------------------------------------------------

    public function test_creation_et_modification_d_une_application(): void
    {
        $this->admin()->get('/applications/nouvelle')->assertOk();

        $this->admin()->post('/applications', ['reference' => ' sigrh ', 'nom' => 'SIGRH', 'description' => 'RH'])
            ->assertRedirect('/applications')->assertSessionHas('success');

        $application = Application::where('reference', 'SIGRH')->firstOrFail();
        $this->assertTrue($application->is_active);
        $this->assertSame($this->admin->id, $application->created_by);

        $this->admin()->get("/applications/{$application->id}/modifier")->assertOk();
        $this->admin()->put("/applications/{$application->id}", ['reference' => 'SIGRH', 'nom' => 'SIGRH v2'])
            ->assertSessionHasNoErrors();
        $this->assertSame('SIGRH v2', $application->refresh()->nom);
    }

    public function test_tout_utilisateur_peut_creer_une_application(): void
    {
        $agent = $this->agent();

        $this->actingAs($agent)->get('/applications/nouvelle')->assertOk();
        $this->actingAs($agent)->post('/applications', ['reference' => 'GMAO', 'nom' => 'GMAO'])
            ->assertRedirect('/applications');

        $application = Application::where('reference', 'GMAO')->firstOrFail();
        $this->assertSame($agent->id, $application->created_by);
        $this->assertTrue($application->is_active);

        // Le créateur peut la modifier.
        $this->actingAs($agent)->put("/applications/{$application->id}", ['reference' => 'GMAO', 'nom' => 'GMAO v2'])
            ->assertSessionHasNoErrors();
        $this->assertSame('GMAO v2', $application->refresh()->nom);
    }

    public function test_creation_en_json_depuis_la_demande(): void
    {
        $this->actingAs($this->agent())
            ->postJson('/applications', ['reference' => 'paie', 'nom' => 'Paie'])
            ->assertCreated()
            ->assertJson(['reference' => 'PAIE', 'nom' => 'Paie']);

        $this->actingAs($this->agent())
            ->postJson('/applications', ['reference' => 'PAIE', 'nom' => 'Doublon'])
            ->assertUnprocessable()->assertJsonValidationErrors('reference');
    }

    public function test_seul_le_createur_ou_l_admin_modifie_et_seul_l_admin_desactive(): void
    {
        $application = Application::factory()->create(['created_by' => $this->agent()->id]);
        $autre = $this->agent();

        $this->actingAs($autre)->get("/applications/{$application->id}/modifier")->assertForbidden();
        $this->actingAs($autre)->put("/applications/{$application->id}", ['reference' => 'X', 'nom' => 'X'])->assertForbidden();
        $this->actingAs($autre)->patch("/applications/{$application->id}/statut", ['is_active' => 0])->assertForbidden();

        $createur = User::find($application->created_by);
        $this->actingAs($createur)->patch("/applications/{$application->id}/statut", ['is_active' => 0])->assertForbidden();

        $this->admin()->get("/applications/{$application->id}/modifier")->assertOk();
    }

    public function test_reference_d_application_unique(): void
    {
        Application::factory()->create(['reference' => 'GED']);

        $this->admin()->from('/applications/nouvelle')
            ->post('/applications', ['reference' => 'ged', 'nom' => 'Doublon'])
            ->assertSessionHasErrors('reference');
    }

    public function test_liste_recherche_et_filtre_d_applications(): void
    {
        Application::factory()->create(['nom' => 'Portail assurés']);
        Application::factory()->inactive()->create(['nom' => 'Ancien intranet']);

        $this->admin()->get('/applications')->assertOk()->assertSee('Portail assurés')->assertSee('Ancien intranet');
        $this->admin()->get('/applications?q=Portail')->assertSee('Portail assurés')->assertDontSee('Ancien intranet');
        $this->admin()->get('/applications?statut=inactif')->assertSee('Ancien intranet')->assertDontSee('Portail assurés');

        // Un utilisateur ne voit pas les applications désactivées.
        $this->actingAs($this->agent())->get('/applications')->assertOk()
            ->assertSee('Portail assurés')->assertDontSee('Ancien intranet');
    }

    public function test_filtre_mes_applications(): void
    {
        $agent = $this->agent();
        Application::factory()->create(['nom' => 'Outil perso', 'created_by' => $agent->id]);
        Application::factory()->create(['nom' => 'Outil commun']);

        $this->actingAs($agent)->get('/applications?miennes=1')->assertOk()
            ->assertSee('Outil perso')->assertDontSee('Outil commun');
    }

    public function test_desactivation_et_reactivation_d_une_application(): void
    {
        $application = Application::factory()->create();

        $this->admin()->from('/applications')
            ->patch("/applications/{$application->id}/statut", ['is_active' => 0])->assertSessionHas('success');
        $this->assertFalse($application->refresh()->is_active);

        $this->admin()->from('/applications')
            ->patch("/applications/{$application->id}/statut", ['is_active' => 1]);
        $this->assertTrue($application->refresh()->is_active);
    }

    // ------------------------------------------------------------------
    // Catégories de ressources
    // ------------------------------------------------------------------

    public function test_creation_et_modification_d_une_categorie(): void
    {
        $this->admin()->get('/admin/categories')->assertOk();
        $this->admin()->get('/admin/categories/nouvelle')->assertOk();

        $this->admin()->post('/admin/categories', ['libelle' => 'consommables', 'description' => 'Toner, papier'])
            ->assertRedirect('/admin/categories')->assertSessionHas('success');

        $categorie = CategorieRessource::where('libelle', 'Consommables')->firstOrFail();
        $this->assertTrue($categorie->is_active);

        $this->admin()->get("/admin/categories/{$categorie->id}/modifier")->assertOk();
        $this->admin()->put("/admin/categories/{$categorie->id}", ['libelle' => 'Consommables bureau'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Consommables bureau', $categorie->refresh()->libelle);

        $this->admin()->from('/admin/categories/nouvelle')
            ->post('/admin/categories', ['libelle' => 'Consommables bureau'])
            ->assertSessionHasErrors('libelle');
    }

    public function test_categorie_utilisee_ne_peut_pas_etre_desactivee(): void
    {
        $categorie = CategorieRessource::factory()->create();
        $ressource = Ressource::factory()->create(['categorie_id' => $categorie->id]);

        $this->admin()->from('/admin/categories')
            ->patch("/admin/categories/{$categorie->id}/statut", ['is_active' => 0])
            ->assertSessionHasErrors('regle_metier');
        $this->assertTrue($categorie->refresh()->is_active);

        $ressource->update(['is_active' => false]);
        $this->admin()->from('/admin/categories')
            ->patch("/admin/categories/{$categorie->id}/statut", ['is_active' => 0])
            ->assertSessionHas('success');
        $this->assertFalse($categorie->refresh()->is_active);
    }

    // ------------------------------------------------------------------
    // Ressources
    // ------------------------------------------------------------------

    public function test_creation_et_modification_d_une_ressource(): void
    {
        $materiel = CategorieRessource::factory()->create(['libelle' => 'Matériel']);
        $this->admin()->get('/admin/ressources/nouvelle')->assertOk()->assertSee('Matériel');

        $this->admin()->post('/admin/ressources', [
            'reference' => 'mat-pc', 'designation' => 'Ordinateur portable', 'categorie_id' => $materiel->id,
            'informations_complementaires' => 'Livré avec sacoche',
        ])->assertRedirect('/admin/ressources');

        $ressource = Ressource::where('reference', 'MAT-PC')->firstOrFail();
        $this->assertSame($materiel->id, $ressource->categorie_id);
        $this->assertSame('Matériel', $ressource->libelleCategorie());

        $this->admin()->get("/admin/ressources/{$ressource->id}/modifier")->assertOk();
        $this->admin()->put("/admin/ressources/{$ressource->id}", [
            'reference' => 'MAT-PC', 'designation' => 'Ordinateur portable 14"', 'categorie_id' => $materiel->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Ordinateur portable 14"', $ressource->refresh()->designation);
    }

    public function test_categorie_inactive_refusee_pour_une_ressource(): void
    {
        $inactive = CategorieRessource::factory()->create(['is_active' => false]);

        $this->admin()->from('/admin/ressources/nouvelle')->post('/admin/ressources', [
            'reference' => 'X-1', 'designation' => 'X', 'categorie_id' => $inactive->id,
        ])->assertSessionHasErrors();

        $this->assertSame(0, Ressource::count());
    }

    public function test_champs_obligatoires_d_une_ressource(): void
    {
        $this->admin()->from('/admin/ressources/nouvelle')
            ->post('/admin/ressources', [])
            ->assertSessionHasErrors(['reference', 'designation', 'categorie_id']);
    }

    public function test_filtre_par_categorie(): void
    {
        Ressource::factory()->dansCategorie('Matériel')->create(['designation' => 'Écran 24']);
        Ressource::factory()->dansCategorie('Accès')->create(['designation' => 'Accès VPN']);
        $acces = CategorieRessource::where('libelle', 'Accès')->firstOrFail();

        $this->admin()->get('/admin/ressources?categorie_id='.$acces->id)
            ->assertOk()->assertSee('Accès VPN')->assertDontSee('Écran 24');
    }

    public function test_desactivation_d_une_ressource(): void
    {
        $ressource = Ressource::factory()->create();

        $this->admin()->from('/admin/ressources')
            ->patch("/admin/ressources/{$ressource->id}/statut", ['is_active' => 0])->assertSessionHas('success');

        $this->assertFalse($ressource->refresh()->is_active);
    }

    public function test_pas_de_suppression(): void
    {
        $ressource = Ressource::factory()->create();

        $this->admin()->delete("/admin/ressources/{$ressource->id}")->assertStatus(405);
        $this->admin()->delete("/admin/categories/{$ressource->categorie_id}")->assertStatus(405);
    }

    public function test_pagination_toujours_affichee(): void
    {
        // 10 éléments par page (App\Support\Pagination::PAR_PAGE) : 11 ressources = 2 pages.
        Ressource::factory()->count(11)->create();

        $this->admin()->get('/admin/ressources')->assertOk()
            ->assertSee('page 1 / 2')->assertSee('page=2', false);
        $this->admin()->get('/admin/ressources?page=2')->assertOk()->assertSee('page 2 / 2');

        // Affichée aussi quand tout tient sur une page.
        $this->admin()->get('/admin/categories')->assertOk()->assertSee('page 1 / 1');
    }

    public function test_seeder_de_demo_idempotent(): void
    {
        $this->seed(ReferentielDemoSeeder::class);
        $this->seed(ReferentielDemoSeeder::class);

        $this->assertSame(4, Application::count());
        $this->assertSame(3, CategorieRessource::count());
        $this->assertSame(6, Ressource::count());
    }
}
