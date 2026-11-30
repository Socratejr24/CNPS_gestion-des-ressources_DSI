<?php

namespace Tests\Feature;

use App\Enums\TypeDestination;
use App\Models\Demande;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Notifications\EvenementDemande;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Présentation commune : fil d'Ariane, libellés, pages d'erreur.
 */
class PresentationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['libelle' => Role::ADMINISTRATEUR]));

        return $admin;
    }

    public function test_fil_d_ariane_rubrique_liste_et_detail(): void
    {
        $admin = $this->admin();
        $agent = User::factory()->create(['prenom' => 'Adou', 'nom' => 'Kouassi']);

        $this->actingAs($admin)->get("/admin/utilisateurs/{$agent->id}")
            ->assertOk()
            ->assertSeeInOrder(['app-fil', 'Administration', 'Utilisateurs', 'Adou Kouassi'], false)
            ->assertSee('href="'.route('admin.utilisateurs.index').'" class="app-fil__lien"', false);

        // Sur la page liste, la liste est l'étape courante (pas de lien vers elle-même).
        $this->actingAs($admin)->get('/admin/utilisateurs')
            ->assertOk()
            ->assertDontSee('class="app-fil__lien"', false)
            ->assertSee('aria-current="page">Utilisateurs', false);
    }

    public function test_fil_d_ariane_decode_les_apostrophes(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/applications/nouvelle')->assertOk()
            ->assertSeeInOrder(['Référentiels', 'Applications', 'Nouvelle application'], false)
            ->assertDontSee('&amp;#039;', false);
    }

    public function test_destination_sans_repetition_du_type(): void
    {
        $service = Service::factory()->create(['libelle' => 'Service Développement IT']);
        $autre = Service::factory()->create(['libelle' => 'Réseaux']);
        $demande = Demande::factory()->create();

        $demande->forceFill(['destination_type' => TypeDestination::SERVICE, 'destination_service_id' => $service->id])->save();
        $this->assertSame('Service Développement IT', $demande->refresh()->libelleDestination());

        $demande->forceFill(['destination_service_id' => $autre->id])->save();
        $this->assertSame('Service : Réseaux', $demande->refresh()->libelleDestination());

        $demande->forceFill(['destination_type' => null, 'destination_service_id' => null])->save();
        $this->assertSame('Non renseignée', $demande->refresh()->libelleDestination());
    }

    public function test_pages_d_erreur_autonomes(): void
    {
        // 404 : police locale, aucune ressource externe.
        $this->get('/page-inexistante')->assertNotFound()
            ->assertSee('Page introuvable')
            ->assertSee('fonts/plus-jakarta-sans.woff2', false)
            ->assertDontSee('googleapis', false);

        // 403 : page dédiée pour un utilisateur sans droit.
        $agent = User::factory()->create(['service_id' => Service::factory()->create()->id]);
        $this->actingAs($agent)->get('/admin/utilisateurs')->assertForbidden()->assertSee('Accès refusé');
    }

    public function test_e_mail_de_notification_en_francais_au_nom_de_l_application(): void
    {
        config(['app.name' => 'Gestion des ressources DSI']);
        $demande = Demande::factory()->create();
        $notification = new EvenementDemande($demande, 'Demande validée', 'Message.', 'check-circle', 'green', null);

        $html = (string) $notification->toMail($demande->demandeur)->render();

        $this->assertStringContainsString('Si le bouton « Ouvrir la demande » ne fonctionne pas', $html);
        $this->assertStringContainsString('Tous droits réservés.', $html);
        $this->assertStringNotContainsString('Laravel', $html);
        $this->assertStringNotContainsString('having trouble', $html);
        $this->assertSame('Gestion des ressources DSI', config('app.name'));
    }

    public function test_page_hors_connexion_sans_ressource_externe(): void
    {
        $contenu = file_get_contents(public_path('offline.html'));

        $this->assertStringNotContainsString('googleapis', $contenu);
        $this->assertStringContainsString('/fonts/plus-jakarta-sans.woff2', $contenu);
        $this->assertFileExists(public_path('fonts/plus-jakarta-sans.woff2'));
    }
}
