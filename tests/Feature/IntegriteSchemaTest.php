<?php

namespace Tests\Feature;

use App\Enums\ActionDemande;
use App\Enums\DemandeStatut;
use App\Exceptions\RegleMetierException;
use App\Models\Demande;
use App\Models\Departement;
use App\Models\Permission;
use App\Models\Ressource;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Services\Demandes\Journal;
use App\Services\Interfaces\IDemandeService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Garanties d'intégrité portées par la base et les modèles (audit BD du 29/11/2026).
 */
class IntegriteSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_colonnes_d_audit_non_assignables_en_masse(): void
    {
        $intrus = User::factory()->create();

        $utilisateur = User::create([
            'nom' => 'Test', 'prenom' => 'Audit', 'email' => 'audit@cnps.ci',
            'created_by' => $intrus->id, 'updated_by' => $intrus->id, 'deleted_by' => $intrus->id,
        ]);
        $role = Role::create(['libelle' => 'Auditeur', 'created_by' => $intrus->id]);
        $permission = Permission::create(['libelle' => 'Lire', 'slug' => 'lire', 'created_by' => $intrus->id]);

        $this->assertNull($utilisateur->created_by);
        $this->assertNull($utilisateur->deleted_by);
        $this->assertNull($role->created_by);
        $this->assertNull($permission->created_by);

        // Rempli par HasAuditFields avec l'utilisateur connecté.
        $this->actingAs($admin = User::factory()->create());
        $this->assertSame($admin->id, Role::create(['libelle' => 'Lecteur'])->created_by);
    }

    public function test_cle_etrangere_sur_l_auteur_d_un_utilisateur(): void
    {
        $auteur = User::factory()->create();
        $utilisateur = User::factory()->create();
        $utilisateur->forceFill(['created_by' => $auteur->id])->save();

        $auteur->forceDelete();

        $this->assertNull($utilisateur->refresh()->created_by);

        $this->expectException(QueryException::class);
        $utilisateur->forceFill(['updated_by' => 999999])->save();
    }

    public function test_lien_role_permission_unique(): void
    {
        $role = Role::create(['libelle' => 'Auditeur']);
        $permission = Permission::create(['libelle' => 'Lire', 'slug' => 'lire']);
        $role->permissions()->attach($permission);

        $this->expectException(QueryException::class);
        $role->permissions()->attach($permission);
    }

    public function test_un_responsable_ne_dirige_qu_un_departement_en_base(): void
    {
        $responsable = User::factory()->create();
        [$a, $b] = Departement::factory()->count(2)->create();

        DB::table('departements')->where('id', $a->id)->update(['responsable_id' => $responsable->id]);
        // Plusieurs départements sans responsable restent permis.
        $this->assertSame(1, Departement::whereNull('responsable_id')->count());

        $this->expectException(QueryException::class);
        DB::table('departements')->where('id', $b->id)->update(['responsable_id' => $responsable->id]);
    }

    public function test_index_sur_les_cles_etrangeres(): void
    {
        foreach ([
            ['utilisateurs', 'service_id'], ['services', 'chef_id'], ['ressources', 'categorie_id'],
            ['demandes', 'destination_service_id'], ['demandes', 'service_demandeur_id'],
            ['demandes', 'departement_demandeur_id'], ['demande_lignes', 'ressource_id'],
        ] as [$table, $colonne]) {
            $this->assertTrue(Schema::hasIndex($table, [$colonne]), "Index manquant : $table.$colonne");
        }
    }

    public function test_historique_non_modifiable_ni_supprimable(): void
    {
        $demande = Demande::factory()->create();
        $evenement = Journal::ajouter($demande, $demande->demandeur, ActionDemande::CREATION, null, DemandeStatut::BROUILLON);

        try {
            $evenement->update(['commentaire' => 'réécrit']);
            $this->fail('Modification de l\'historique acceptée.');
        } catch (\LogicException) {
        }

        try {
            $evenement->delete();
            $this->fail('Suppression de l\'historique acceptée.');
        } catch (\LogicException) {
        }

        $this->assertNull($evenement->refresh()->commentaire);
    }

    public function test_seul_un_brouillon_peut_etre_supprime(): void
    {
        $brouillon = Demande::factory()->create();
        Journal::ajouter($brouillon, $brouillon->demandeur, ActionDemande::CREATION, null, DemandeStatut::BROUILLON);
        $brouillon->delete();
        $this->assertDatabaseMissing('demande_evenements', ['demande_id' => $brouillon->id]);

        $soumise = Demande::factory()->create();
        $soumise->forceFill(['statut' => DemandeStatut::EN_ATTENTE_N1])->save();

        $this->expectException(RegleMetierException::class);
        $soumise->delete();
    }

    public function test_destination_coherente_garantie_par_la_base(): void
    {
        $demande = Demande::factory()->create();
        $service = Service::factory()->create();
        $departement = Departement::factory()->create();

        // Brouillon incomplet : type choisi, destination encore vide.
        DB::table('demandes')->where('id', $demande->id)->update(['destination_type' => 'SERVICE']);
        DB::table('demandes')->where('id', $demande->id)->update(['destination_service_id' => $service->id]);

        try {
            DB::table('demandes')->where('id', $demande->id)->update(['destination_departement_id' => $departement->id]);
            $this->fail('Deux destinations acceptées.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('demandes_destination_coherente', $e->getMessage());
        }

        $this->expectException(QueryException::class);
        DB::table('demandes')->where('id', $demande->id)->update(['destination_type' => null]);
    }

    public function test_quantites_valides_garanties_par_la_base(): void
    {
        $demande = Demande::factory()->create();
        $ligne = $demande->lignes()->create(['ressource_id' => Ressource::factory()->create()->id, 'quantite_demandee' => 1]);

        foreach ([['quantite_demandee' => 0], ['quantite_fournie' => -1]] as $valeurs) {
            try {
                DB::table('demande_lignes')->where('id', $ligne->id)->update($valeurs);
                $this->fail('Quantité invalide acceptée : '.json_encode($valeurs));
            } catch (QueryException $e) {
                // MySQL refuse un négatif dès la colonne non signée (« Out of range »), avant le CHECK :
                // le refus est le même, seul le message change selon le moteur.
                $this->assertMatchesRegularExpression('/demande_lignes_quantites_valides|Out of range value/', $e->getMessage());
            }
        }

        DB::table('demande_lignes')->where('id', $ligne->id)->update(['quantite_fournie' => 0]);
        $this->assertSame(0, $ligne->refresh()->quantite_fournie);
    }

    public function test_noms_d_index_compatibles_mysql(): void
    {
        // MySQL refuse les identifiants de plus de 64 caractères (erreur 1059), SQLite non :
        // un nom généré trop long ne casserait la migration qu'en production. Le nommer explicitement.
        $tropLongs = [];
        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            foreach (Schema::getIndexes($table) as $index) {
                if (mb_strlen($index['name']) > 64) {
                    $tropLongs[] = "$table.{$index['name']} (".mb_strlen($index['name']).')';
                }
            }
            foreach (array_keys($this->clesEtrangeresAttendues($table)) as $nom) {
                if (mb_strlen($nom) > 64) {
                    $tropLongs[] = "$table.$nom (".mb_strlen($nom).')';
                }
            }
        }

        $this->assertSame([], $tropLongs, 'Noms de plus de 64 caractères : '.implode(', ', $tropLongs));
    }

    /** Noms que Laravel donne aux clés étrangères sous MySQL (« table_colonne_foreign »). */
    private function clesEtrangeresAttendues(string $table): array
    {
        $noms = [];
        foreach (Schema::getForeignKeys($table) as $cle) {
            $noms[strtolower($table.'_'.implode('_', $cle['columns']).'_foreign')] = true;
        }

        return $noms;
    }

    public function test_categorie_de_ressource_obligatoire_en_base(): void
    {
        $this->expectException(QueryException::class);
        DB::table('ressources')->insert(['reference' => 'SANS-CAT', 'designation' => 'Sans catégorie']);
    }

    public function test_collision_de_reference_rejouee(): void
    {
        $demandeur = User::factory()->create(['service_id' => Service::factory()->create()->id]);
        $autre = Demande::factory()->create();

        // Simule une création concurrente : à la première tentative, juste avant l'insertion,
        // une autre demande prend la référence calculée. L'annulation de la transaction
        // efface aussi cette collision simulée : la seconde tentative aboutit.
        $tentatives = 0;
        Demande::creating(function (Demande $demande) use (&$tentatives, $autre) {
            if (str_starts_with($demande->reference, 'DEM-2')) {
                if (++$tentatives === 1) {
                    DB::table('demandes')->where('id', $autre->id)->update(['reference' => $demande->reference]);
                }
            }
        });

        $demande = app(IDemandeService::class)->creer($demandeur, ['objet' => 'Concurrente', 'lignes' => []]);

        $this->assertSame(2, $tentatives);
        $this->assertMatchesRegularExpression('/^DEM-\d{4}-00001$/', $demande->reference);
        $this->assertSame(1, Demande::where('objet', 'Concurrente')->count());
        $this->assertSame(1, $demande->evenements()->count());
    }

    public function test_role_et_permission_supprimes_restaures_a_la_recreation(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['libelle' => Role::ADMINISTRATEUR]));

        $role = Role::create(['libelle' => 'Auditeur', 'description' => 'Ancienne']);
        $permission = Permission::create(['libelle' => 'Lire', 'slug' => 'lire']);
        $role->permissions()->attach($permission);
        $role->utilisateurs()->attach(User::factory()->create());
        $role->delete();
        $permission->roles()->attach(Role::create(['libelle' => 'Lecteur']));
        $permission->delete();

        $this->actingAs($admin)->post('/admin/roles', ['libelle' => 'Auditeur'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($admin)->post('/admin/roles/permissions', ['libelle' => 'Lire tout', 'slug' => 'lire'])
            ->assertSessionHasNoErrors();

        $restaure = Role::withTrashed()->where('libelle', 'Auditeur')->sole();
        $this->assertSame($role->id, $restaure->id);
        $this->assertFalse($restaure->trashed());
        $this->assertNull($restaure->description);
        $this->assertNull($restaure->deleted_by);
        $this->assertSame(0, $restaure->utilisateurs()->count());
        $this->assertSame(0, $restaure->permissions()->count());

        $restauree = Permission::withTrashed()->where('slug', 'lire')->sole();
        $this->assertSame($permission->id, $restauree->id);
        $this->assertSame('Lire tout', $restauree->libelle);
        $this->assertSame(0, $restauree->roles()->count());

        // Un rôle actif garde son libellé réservé.
        $this->actingAs($admin)->post('/admin/roles', ['libelle' => 'Auditeur'])->assertSessionHasErrors('libelle');
    }

    public function test_anomalie_lignes_referencent_les_lignes_de_la_demande(): void
    {
        $demande = Demande::factory()->create();
        $ligne = $demande->lignes()->create(['ressource_id' => Ressource::factory()->create()->id, 'quantite_demandee' => 2]);
        $anomalie = $demande->anomalies()->create(['nature' => 'RESSOURCE_MANQUANTE', 'description' => 'x']);
        $anomalie->lignes()->create(['demande_ligne_id' => $ligne->id, 'quantite' => 1]);

        $this->assertSame($ligne->id, $anomalie->lignes()->sole()->demandeLigne->id);

        // Une ligne citée par une anomalie ne peut plus être supprimée.
        $this->expectException(QueryException::class);
        DB::table('demande_lignes')->where('id', $ligne->id)->delete();
    }

    public function test_validateur_et_affectation_sans_requete_repetee(): void
    {
        $chef = User::factory()->create(['service_id' => ($service = Service::factory()->create())->id]);
        $service->forceFill(['chef_id' => $chef->id])->save();
        $chef = User::find($chef->id);

        DB::enableQueryLog();
        foreach (range(1, 3) as $ignore) {
            $this->assertTrue($chef->estValidateur());
            $this->assertTrue($chef->aUneAffectation());
        }
        $this->assertLessThanOrEqual(2, count(DB::getQueryLog()));
    }

    public function test_chargement_paresseux_detecte_hors_production(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());

        User::factory()->count(2)->create();

        $this->expectException(LazyLoadingViolationException::class);
        User::all()->first()->service;
    }
}
