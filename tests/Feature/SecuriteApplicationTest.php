<?php

namespace Tests\Feature;

use App\Enums\DemandeStatut;
use App\Models\Demande;
use App\Models\Role;
use App\Models\User;
use App\Services\Ldap\AnnuaireIndisponibleException;
use App\Services\Ldap\NativeAnnuaireLdap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Protections transverses (audit applicatif du 29/11/2026).
 */
class SecuriteApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_entetes_de_securite(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'")
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_api_de_test_supprimee(): void
    {
        $this->postJson('/test-api/utilisateurs', ['nom' => 'Pirate'])->assertNotFound();
        $this->getJson('/test-api/roles')->assertNotFound();
    }

    public function test_plafond_d_echecs_de_connexion_par_ip(): void
    {
        // Un mot de passe essayé sur de nombreux identifiants différents (pulvérisation).
        for ($i = 1; $i <= 50; $i++) {
            $this->postJson('/login', ['mode' => 'prestataire', 'identifiant' => "inconnu{$i}@ex.ci", 'password' => 'Azerty123'])
                ->assertStatus(422);
        }

        $this->postJson('/login', ['mode' => 'prestataire', 'identifiant' => 'encore@ex.ci', 'password' => 'Azerty123'])
            ->assertStatus(429)
            ->assertJsonPath('message', fn (string $m) => str_starts_with($m, 'Trop de tentatives'));
    }

    public function test_ldap_non_chiffre_refuse_en_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $config = config('ldap');
        $annuaire = new NativeAnnuaireLdap(['use_ssl' => false, 'use_tls' => false, 'autoriser_sans_chiffrement' => false] + $config);

        try {
            $annuaire->authentifier('m1001', 'secret');
            $this->fail('Connexion LDAP non chiffrée acceptée en production.');
        } catch (AnnuaireIndisponibleException $e) {
            $this->assertStringContainsString('non chiffrée', $e->getMessage());
        }

        // Avec la dérogation, le contrôle laisse passer (l'échec éventuel vient ensuite du réseau ou de l'extension).
        $avecDerogation = new NativeAnnuaireLdap(['use_ssl' => false, 'use_tls' => false, 'autoriser_sans_chiffrement' => true, 'timeout' => 1, 'host' => '127.0.0.1', 'port' => 1] + $config);
        try {
            $avecDerogation->authentifier('m1001', 'secret');
        } catch (AnnuaireIndisponibleException $e) {
            $this->assertStringNotContainsString('non chiffrée', $e->getMessage());
        }
    }

    public function test_export_csv_neutralise_les_formules(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['libelle' => Role::ADMINISTRATEUR]));

        $demande = Demande::factory()->create(['objet' => '=HYPERLINK("http://pirate.example","Cliquez")']);
        $demande->forceFill(['statut' => DemandeStatut::EN_ATTENTE_N1, 'soumise_le' => now()])->save();

        $contenu = $this->actingAs($admin)->get('/admin/demandes/export')->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $contenu);
        $this->assertStringNotContainsString(';=HYPERLINK', $contenu);
        $this->assertStringNotContainsString(';"=HYPERLINK', $contenu);
    }
}
