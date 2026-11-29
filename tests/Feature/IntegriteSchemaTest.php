<?php

namespace Tests\Feature;

use App\Enums\ActionDemande;
use App\Enums\DemandeStatut;
use App\Exceptions\RegleMetierException;
use App\Models\Demande;
use App\Models\Departement;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Demandes\Journal;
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

    public function test_chargement_paresseux_detecte_hors_production(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());

        User::factory()->count(2)->create();

        $this->expectException(LazyLoadingViolationException::class);
        User::all()->first()->service;
    }
}
