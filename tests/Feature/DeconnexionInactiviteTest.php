<?php

namespace Tests\Feature;

use App\Http\Middleware\DeconnecterSiInactif;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Déconnexion automatique après 30 minutes d'inactivité.
 */
class DeconnexionInactiviteTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['session.inactivite' => 30]);

        $this->agent = User::factory()->create(['service_id' => Service::factory()->create()->id]);
    }

    /** Session ouverte avec une dernière activité il y a $minutes minutes. */
    private function actifIlYa(int $minutes)
    {
        return $this->actingAs($this->agent)
            ->withSession([DeconnecterSiInactif::CLE => now()->subMinutes($minutes)->getTimestamp()]);
    }

    public function test_reste_connecte_avant_30_minutes(): void
    {
        $this->actifIlYa(29)->get('/dashboard')->assertOk();
        $this->assertAuthenticatedAs($this->agent);
    }

    public function test_deconnecte_apres_30_minutes_d_inactivite(): void
    {
        $this->actifIlYa(31)->get('/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['identifiant' => 'Votre session a expiré après 30 minutes d\'inactivité. Reconnectez-vous.']);

        $this->assertGuest();
    }

    public function test_reponse_json_apres_expiration(): void
    {
        $this->actifIlYa(31)->postJson('/session/maintenir')
            ->assertStatus(401)
            ->assertJsonPath('redirect', route('login'));

        $this->assertGuest();
    }

    public function test_chaque_requete_repousse_l_echeance(): void
    {
        $this->actifIlYa(25)->postJson('/session/maintenir')->assertNoContent();

        // 25 + 10 = 35 minutes depuis l'ancienne activité, mais seulement 10 depuis le signal.
        $this->travel(10)->minutes();
        $this->get('/dashboard')->assertOk();
        $this->assertAuthenticatedAs($this->agent);
    }

    public function test_duree_configurable(): void
    {
        config(['session.inactivite' => 5]);

        $this->actifIlYa(6)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_la_connexion_demarre_le_compteur(): void
    {
        $prestataire = User::factory()->create([
            'categorie' => 'PRESTATAIRE', 'email' => 'presta@exemple.ci', 'service_id' => Service::factory()->create()->id,
        ]);

        $this->postJson('/login', ['mode' => 'prestataire', 'identifiant' => 'presta@exemple.ci', 'password' => 'password'])
            ->assertOk()
            ->assertSessionHas(DeconnecterSiInactif::CLE);
    }

    public function test_surveillance_presente_dans_les_pages_et_message_a_la_connexion(): void
    {
        $this->actingAs($this->agent)->get('/dashboard')
            ->assertOk()
            ->assertSee('surveillanceInactivite', false)
            ->assertSee('Êtes-vous toujours là ?');

        auth()->logout();
        // Message transmis au composant Alpine de la page de connexion (encodé en JavaScript).
        $this->get('/login?inactivite=1')->assertOk()->assertSee('Votre session a expiré après 30 minutes', false);
    }
}
