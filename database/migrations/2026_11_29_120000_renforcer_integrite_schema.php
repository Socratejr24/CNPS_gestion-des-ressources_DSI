<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Renforcement de l'intégrité et des performances du schéma (audit BD du 29/11/2026).
 *
 * - utilisateurs : clés étrangères sur les colonnes d'audit (absentes depuis la migration initiale) ;
 * - roles_permissions : un lien rôle ↔ permission n'existe qu'une fois ;
 * - departements : un utilisateur ne dirige qu'un seul département (RG-16), garanti par la base ;
 * - index sur les clés étrangères lues par les circuits et les listes. MySQL les crée
 *   automatiquement, SQLite et PostgreSQL non : on n'ajoute que ceux qui manquent.
 */
return new class extends Migration
{
    /** Colonnes à indexer : [table, colonne]. */
    private const INDEX = [
        ['utilisateurs', 'service_id'],
        ['utilisateurs_roles', 'role_id'],
        ['roles_permissions', 'permission_id'],
        ['departements', 'structure_id'],
        ['services', 'departement_id'],
        ['services', 'chef_id'],
        ['ressources', 'categorie_id'],
        ['demandes', 'application_id'],
        ['demandes', 'destination_departement_id'],
        ['demandes', 'destination_service_id'],
        ['demandes', 'destination_utilisateur_id'],
        ['demandes', 'service_demandeur_id'],
        ['demandes', 'departement_demandeur_id'],
        ['demande_lignes', 'ressource_id'],
        ['demande_anomalies', 'demande_id'],
    ];

    public function up(): void
    {
        // 1. Colonnes d'audit des utilisateurs : orphelins remis à null, puis clés étrangères.
        foreach (['created_by', 'updated_by', 'deleted_by'] as $colonne) {
            DB::table('utilisateurs')
                ->whereNotNull($colonne)
                ->whereNotIn($colonne, DB::table('utilisateurs')->select('id'))
                ->update([$colonne => null]);
        }

        Schema::table('utilisateurs', function (Blueprint $table) {
            $table->foreign('created_by')->references('id')->on('utilisateurs')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('utilisateurs')->nullOnDelete();
            $table->foreign('deleted_by')->references('id')->on('utilisateurs')->nullOnDelete();
        });

        // 2. roles_permissions : suppression des doublons (on garde le plus ancien), puis unicité.
        $aGarder = DB::table('roles_permissions')
            ->selectRaw('min(id)')
            ->groupBy('role_id', 'permission_id');
        DB::table('roles_permissions')->whereNotIn('id', $aGarder)->delete();

        Schema::table('roles_permissions', function (Blueprint $table) {
            $table->unique(['role_id', 'permission_id']);
        });

        // 3. Un responsable (N+2) ne dirige qu'un seul département. Plusieurs NULL restent permis.
        Schema::table('departements', function (Blueprint $table) {
            $table->unique('responsable_id');
        });

        // 4. Index des clés étrangères manquants.
        foreach (self::INDEX as [$table, $colonne]) {
            if (! Schema::hasIndex($table, [$colonne])) {
                Schema::table($table, fn (Blueprint $t) => $t->index($colonne));
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEX as [$table, $colonne]) {
            $nom = $table.'_'.$colonne.'_index';
            if (Schema::hasIndex($table, $nom)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropIndex($nom));
            }
        }

        // MySQL exige un index sous chaque clé étrangère : on le recrée avant de retirer l'unicité.
        Schema::table('departements', function (Blueprint $table) {
            $table->index('responsable_id');
            $table->dropUnique(['responsable_id']);
        });

        Schema::table('roles_permissions', function (Blueprint $table) {
            $table->index('role_id');
            $table->dropUnique(['role_id', 'permission_id']);
        });

        Schema::table('utilisateurs', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropForeign(['deleted_by']);
        });
    }
};
