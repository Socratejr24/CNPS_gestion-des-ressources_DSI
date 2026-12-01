<?php

namespace Tests\Feature;

use App\Enums\ActionDemande;
use App\Enums\DemandeStatut;
use App\Models\Demande;
use App\Models\Departement;
use App\Models\Ressource;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Notifications\EvenementDemande;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Demande d'informations complémentaires : le demandeur peut modifier sa demande et la renvoyer.
 * Notifications : le N+1 apprend la décision du N+2 ; e-mail actif par défaut.
 */
class ComplementDemandeTest extends TestCase
{
    use RefreshDatabase;

    private Role $demandeurRole;

    private User $agent;

    private User $chef;

    private User $responsable;

    private User $receveur;

    private Service $serviceDestinataire;

    private Ressource $ressource;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->demandeurRole = Role::create(['libelle' => Role::DEMANDEUR]);
        $receveurRole = Role::create(['libelle' => Role::RECEVEUR]);

        $departement = Departement::factory()->create();
        $service = Service::factory()->create(['departement_id' => $departement->id]);
        $this->agent = $this->membre($service, 'Agent');
        $this->chef = $this->membre($service, 'Chef');
        $this->responsable = $this->membre(null, 'Responsable');
        $service->forceFill(['chef_id' => $this->chef->id])->save();
        $departement->forceFill(['responsable_id' => $this->responsable->id])->save();

        $this->serviceDestinataire = Service::factory()->create(['libelle' => 'Support']);
        $this->receveur = $this->membre($this->serviceDestinataire, 'Receveur');
        $this->receveur->roles()->attach($receveurRole);

        $this->ressource = Ressource::factory()->create(['designation' => 'Écran']);
    }

    private function membre(?Service $service, string $nom): User
    {
        $user = User::factory()->create(['service_id' => $service?->id, 'nom' => $nom]);
        $user->roles()->attach($this->demandeurRole);

        return $user;
    }

    private function demandeSoumise(): Demande
    {
        $this->actingAs($this->agent)->post('/demandes', [
            'action' => 'soumettre',
            'objet' => 'Écran supplémentaire',
            'description' => 'Double écran pour le développement.',
            'destination_type' => 'SERVICE',
            'destination_service_id' => $this->serviceDestinataire->id,
            'lignes' => [['ressource_id' => $this->ressource->id, 'quantite' => 1]],
        ]);

        return Demande::latest('id')->firstOrFail();
    }

    /** Champs du formulaire « compléter », à partir de la demande. */
    private function formulaire(Demande $demande, array $modifications = []): array
    {
        return $modifications + [
            'objet' => $demande->objet,
            'description' => $demande->description,
            'destination_type' => 'SERVICE',
            'destination_service_id' => $this->serviceDestinataire->id,
            'lignes' => [['ressource_id' => $this->ressource->id, 'quantite' => 1]],
            'reponse' => 'Voici les précisions demandées.',
        ];
    }

    // ------------------------------------------------------------------
    // Modifier et renvoyer
    // ------------------------------------------------------------------

    public function test_le_demandeur_modifie_et_renvoie_sa_demande(): void
    {
        $demande = $this->demandeSoumise();
        $this->actingAs($this->chef)->post("/demandes/{$demande->id}/informations", ['question' => 'Combien d\'écrans exactement ?']);

        // La page de la demande propose de la modifier.
        $this->actingAs($this->agent)->get("/demandes/{$demande->id}")
            ->assertOk()->assertSee(route('demandes.completer', $demande), false);

        // Le formulaire affiche la question.
        $this->actingAs($this->agent)->get("/demandes/{$demande->id}/completer")
            ->assertOk()->assertSee('Combien d\'écrans exactement ?')->assertSee('Renvoyer la demande');

        $this->actingAs($this->agent)->put("/demandes/{$demande->id}/completer", $this->formulaire($demande, [
            'objet' => 'Trois écrans supplémentaires',
            'lignes' => [['ressource_id' => $this->ressource->id, 'quantite' => 3]],
            'reponse' => 'Il en faut trois, j\'ai corrigé la quantité.',
        ]))->assertRedirect("/demandes/{$demande->id}")->assertSessionHasNoErrors();

        $demande->refresh();
        $this->assertSame(DemandeStatut::EN_ATTENTE_N1, $demande->statut);
        $this->assertSame('Trois écrans supplémentaires', $demande->objet);
        $this->assertSame(3, $demande->lignes()->sole()->quantite_demandee);
        $this->assertTrue($demande->evenements()->where('action', ActionDemande::MODIFICATION)->exists());
        $this->assertStringContainsString('Demande modifiée.', $demande->evenements()->where('action', ActionDemande::REPONSE_INFORMATIONS)->value('commentaire'));
    }

    public function test_destination_modifiable_si_la_question_vient_d_un_valideur(): void
    {
        $autre = Service::factory()->create(['libelle' => 'Réseaux']);
        $demande = $this->demandeSoumise();
        $this->actingAs($this->chef)->post("/demandes/{$demande->id}/informations", ['question' => 'Le bon service ?']);

        $this->actingAs($this->agent)->put("/demandes/{$demande->id}/completer", $this->formulaire($demande, [
            'destination_service_id' => $autre->id,
        ]))->assertSessionHasNoErrors();

        $this->assertSame($autre->id, $demande->refresh()->destination_service_id);
    }

    public function test_modifier_et_renvoyer_apres_une_question_du_n2(): void
    {
        $demande = $this->demandeSoumise();
        $this->actingAs($this->chef)->post("/demandes/{$demande->id}/valider");
        $this->actingAs($this->responsable)->post("/demandes/{$demande->id}/informations", ['question' => 'Un seul écran suffit-il ?']);
        $this->assertSame(DemandeStatut::INFO_COMPLEMENTAIRE_DEMANDEE, $demande->refresh()->statut);

        $this->actingAs($this->agent)->get("/demandes/{$demande->id}")
            ->assertOk()->assertSee('Modifier la demande')->assertSee(route('demandes.completer', $demande), false);

        $this->actingAs($this->agent)->put("/demandes/{$demande->id}/completer", $this->formulaire($demande, [
            'lignes' => [['ressource_id' => $this->ressource->id, 'quantite' => 2]],
            'reponse' => 'Deux écrans, quantité corrigée.',
        ]))->assertSessionHasNoErrors();

        // L'e-mail de la question rappelle la possibilité de modifier la demande.
        $question = new EvenementDemande($demande->refresh(), 'Informations demandées', 'Un seul écran suffit-il ?', 'message', 'orange', ActionDemande::DEMANDE_INFORMATIONS->value);
        $mail = $question->toMail($this->agent);
        $this->assertSame('Répondre ou modifier la demande', $mail->actionText);
        $this->assertStringContainsString('modifier votre demande', implode(' ', $mail->introLines));

        // Retour au N+2, sans refaire la validation N+1.
        $demande->refresh();
        $this->assertSame(DemandeStatut::EN_ATTENTE_N2, $demande->statut);
        $this->assertSame(2, $demande->lignes()->sole()->quantite_demandee);
    }

    public function test_destination_figee_si_la_question_vient_du_receveur(): void
    {
        $autre = Service::factory()->create(['libelle' => 'Réseaux']);
        $demande = $this->demandeSoumise();
        $this->actingAs($this->chef)->post("/demandes/{$demande->id}/valider");
        $this->actingAs($this->responsable)->post("/demandes/{$demande->id}/valider");
        $this->actingAs($this->receveur)->post("/demandes/{$demande->id}/prise-en-charge");
        $this->actingAs($this->receveur)->post("/demandes/{$demande->id}/informations-receveur", ['question' => 'Quel modèle ?']);
        $this->assertSame(DemandeStatut::INFO_COMPLEMENTAIRE_DEMANDEE, $demande->refresh()->statut);

        $this->actingAs($this->agent)->get("/demandes/{$demande->id}/completer")
            ->assertOk()->assertSee('sa destination ne peut plus être modifiée');

        $this->actingAs($this->agent)->put("/demandes/{$demande->id}/completer", $this->formulaire($demande, [
            'destination_service_id' => $autre->id,
            'description' => 'Modèle 24 pouces.',
        ]))->assertSessionHasNoErrors();

        $demande->refresh();
        $this->assertSame($this->serviceDestinataire->id, $demande->destination_service_id);
        $this->assertSame('Modèle 24 pouces.', $demande->description);
        $this->assertSame(DemandeStatut::EN_COURS_TRAITEMENT, $demande->statut);
        $this->assertSame($this->receveur->id, $demande->receveur_id);
    }

    public function test_reponse_obligatoire_et_controles_de_soumission(): void
    {
        $demande = $this->demandeSoumise();
        $this->actingAs($this->chef)->post("/demandes/{$demande->id}/informations", ['question' => 'Précisez.']);

        $this->actingAs($this->agent)->put("/demandes/{$demande->id}/completer", $this->formulaire($demande, ['reponse' => '']))
            ->assertSessionHasErrors('reponse');

        // Plus aucune ressource : refusé comme à la soumission, rien n'est modifié.
        $this->actingAs($this->agent)->put("/demandes/{$demande->id}/completer", $this->formulaire($demande, [
            'objet' => 'Ne doit pas être enregistré',
            'lignes' => [],
        ]))->assertSessionHasErrors('regle_metier');

        $demande->refresh();
        $this->assertSame(DemandeStatut::INFO_COMPLEMENTAIRE_DEMANDEE, $demande->statut);
        $this->assertSame('Écran supplémentaire', $demande->objet);
        $this->assertSame(1, $demande->lignes()->count());
    }

    public function test_reserve_au_demandeur_et_a_une_demande_d_informations_en_cours(): void
    {
        $demande = $this->demandeSoumise();

        // Pas de question en cours : formulaire inaccessible.
        $this->actingAs($this->agent)->get("/demandes/{$demande->id}/completer")->assertForbidden();

        $this->actingAs($this->chef)->post("/demandes/{$demande->id}/informations", ['question' => 'Précisez.']);
        $this->actingAs($this->chef)->get("/demandes/{$demande->id}/completer")->assertForbidden();
        $this->actingAs($this->chef)->put("/demandes/{$demande->id}/completer", $this->formulaire($demande))->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Notifications et e-mails
    // ------------------------------------------------------------------

    public function test_e_mail_actif_par_defaut_a_chaque_etape(): void
    {
        Notification::fake();
        $this->demandeSoumise();

        Notification::assertSentTo($this->chef, EvenementDemande::class, fn ($n, $canaux) => in_array('mail', $canaux, true));
    }

    public function test_le_n1_apprend_la_validation_du_n2(): void
    {
        $demande = $this->demandeSoumise();
        $this->actingAs($this->chef)->post("/demandes/{$demande->id}/valider");

        Notification::fake();
        $this->actingAs($this->responsable)->post("/demandes/{$demande->id}/valider");

        Notification::assertSentTo($this->chef, EvenementDemande::class, fn ($n) => str_contains($n->toArray($this->chef)['titre'], 'validée par le N+2'));
        Notification::assertSentTo($this->agent, EvenementDemande::class);
        Notification::assertSentTo($this->receveur, EvenementDemande::class);
    }

    public function test_le_n1_apprend_le_rejet_du_n2(): void
    {
        $demande = $this->demandeSoumise();
        $this->actingAs($this->chef)->post("/demandes/{$demande->id}/valider");

        Notification::fake();
        $this->actingAs($this->responsable)->post("/demandes/{$demande->id}/rejeter", ['motif' => 'Budget épuisé.']);

        Notification::assertSentTo($this->chef, EvenementDemande::class, fn ($n) => str_contains($n->toArray($this->chef)['titre'], 'rejetée par le N+2'));
        Notification::assertSentTo($this->agent, EvenementDemande::class);
    }

    public function test_la_reponse_va_a_l_auteur_de_la_derniere_question(): void
    {
        // Première question du N+1, réponse, puis validations et seconde question du receveur.
        $demande = $this->demandeSoumise();
        $this->actingAs($this->chef)->post("/demandes/{$demande->id}/informations", ['question' => 'Pour quel projet ?']);
        $this->actingAs($this->agent)->post("/demandes/{$demande->id}/reponse", ['reponse' => 'Projet GRH.']);
        $this->actingAs($this->chef)->post("/demandes/{$demande->id}/valider");
        $this->actingAs($this->responsable)->post("/demandes/{$demande->id}/valider");
        $this->actingAs($this->receveur)->post("/demandes/{$demande->id}/prise-en-charge");
        $this->actingAs($this->receveur)->post("/demandes/{$demande->id}/informations-receveur", ['question' => 'HDMI ou DisplayPort ?']);

        Notification::fake();
        $this->actingAs($this->agent)->post("/demandes/{$demande->id}/reponse", ['reponse' => 'DisplayPort.'])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($this->receveur, EvenementDemande::class, fn ($n) => str_contains($n->toArray($this->receveur)['titre'], 'Réponse du demandeur'));
        Notification::assertNotSentTo($this->chef, EvenementDemande::class);

        // Le niveau de la réponse est celui de la dernière question (receveur : aucun niveau), pas « N1 ».
        $reponses = $demande->evenements()->where('action', ActionDemande::REPONSE_INFORMATIONS)->get();
        $this->assertSame(['N1', null], $reponses->pluck('niveau')->all());
        $this->assertSame(DemandeStatut::EN_COURS_TRAITEMENT, $demande->refresh()->statut);
    }

    public function test_le_valideur_est_prevenu_de_la_demande_modifiee(): void
    {
        $demande = $this->demandeSoumise();
        $this->actingAs($this->chef)->post("/demandes/{$demande->id}/informations", ['question' => 'Précisez.']);

        Notification::fake();
        $this->actingAs($this->agent)->put("/demandes/{$demande->id}/completer", $this->formulaire($demande));

        Notification::assertSentTo($this->chef, EvenementDemande::class, fn ($n) => str_contains($n->toArray($this->chef)['message'], 'Demande modifiée.'));
    }
}
