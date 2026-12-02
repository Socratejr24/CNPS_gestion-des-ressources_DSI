<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Demandes de ressources (SFD §6 à §10) : demandes, lignes, historique, anomalies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes', function (Blueprint $table) {
            $table->id();
            // Référence unique générée par l'application (SFD §6.2), ex. DEM-2026-00001.
            $table->string('reference', 30)->unique();
            $table->foreignId('demandeur_id')->constrained('utilisateurs')->restrictOnDelete();
            $table->foreignId('application_id')->nullable()->index()->constrained('applications')->nullOnDelete();
            $table->string('objet');
            $table->text('description')->nullable();               // description ou motif
            $table->text('informations_complementaires')->nullable();

            // Destination unique (RG-13, RG-14) : seule la colonne du type est renseignée
            // (règle demandes_destination_coherente ci-dessous).
            $table->string('destination_type', 20)->nullable();
            $table->foreignId('destination_departement_id')->nullable()->index()->constrained('departements')->restrictOnDelete();
            $table->foreignId('destination_service_id')->nullable()->index()->constrained('services')->restrictOnDelete();
            $table->foreignId('destination_utilisateur_id')->nullable()->index()->constrained('utilisateurs')->restrictOnDelete();

            $table->string('statut', 40)->default('BROUILLON')->index();
            // Demande d'informations complémentaires (SFD §10.2) : statut à reprendre et auteur.
            $table->string('statut_retour_complement', 40)->nullable();
            $table->foreignId('complement_demande_par_id')->nullable()->constrained('utilisateurs')->nullOnDelete();

            // Contexte du demandeur figé à la soumission : base du circuit N+1 / N+2
            // (RG-15, RG-16). Le service reste vide pour une demande de N+2.
            $table->foreignId('service_demandeur_id')->nullable()->index()->constrained('services')->restrictOnDelete();
            $table->foreignId('departement_demandeur_id')->nullable()->index()->constrained('departements')->restrictOnDelete();

            // Traitement (SFD §8) : receveur attitré après prise en charge (RG-23).
            $table->foreignId('receveur_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamp('soumise_le')->nullable();
            $table->timestamp('prise_en_charge_le')->nullable();
            $table->date('mise_a_disposition_le')->nullable();
            $table->text('observations_mise_a_disposition')->nullable();
            $table->timestamp('cloturee_le')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();

            $table->index(['demandeur_id', 'statut']);
            $table->index(['receveur_id', 'statut']);
        });

        // Ressources souhaitées (SFD §6.2), puis quantités fournies (SFD §8.4).
        Schema::create('demande_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->foreignId('ressource_id')->index()->constrained('ressources')->restrictOnDelete();
            $table->unsignedInteger('quantite_demandee')->default(1);
            $table->unsignedInteger('quantite_fournie')->nullable();
            $table->text('observation')->nullable();
            $table->timestamps();
            $table->unique(['demande_id', 'ressource_id']);
        });

        // Historique (SFD §13.2, RG-33) : jamais modifié (garanti par le modèle). La cascade
        // ne sert qu'à la suppression d'un brouillon, seule suppression autorisée.
        Schema::create('demande_evenements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->foreignId('utilisateur_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->string('action', 40);
            $table->string('ancien_statut', 40)->nullable();
            $table->string('nouveau_statut', 40)->nullable();
            $table->string('niveau', 10)->nullable();                // N1 / N2 pour les validations
            $table->text('commentaire')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['demande_id', 'created_at']);
        });

        // Anomalies de réception (SFD §9.2) et leur régularisation (SFD §9.3).
        Schema::create('demande_anomalies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->index()->constrained('demandes')->cascadeOnDelete();
            $table->foreignId('signalee_par_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->string('nature', 40);
            $table->text('description');
            $table->foreignId('regularisee_par_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamp('regularisee_le')->nullable();
            $table->text('explication_regularisation')->nullable();
            $table->timestamps();
        });

        // Ressources concernées par une anomalie. Une ligne citée ne peut plus être supprimée.
        Schema::create('demande_anomalie_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_anomalie_id')->constrained('demande_anomalies')->cascadeOnDelete();
            $table->foreignId('demande_ligne_id')->index()->constrained('demande_lignes')->restrictOnDelete();
            $table->unsignedInteger('quantite')->default(0); // 0 : quantité non précisée
            $table->timestamps();
            // Nom explicite : le nom généré (67 caractères) dépasse la limite de 64 de MySQL.
            $table->unique(['demande_anomalie_id', 'demande_ligne_id'], 'anomalie_lignes_anomalie_ligne_unique');
        });

        $this->creerRegles();
    }

    public function down(): void
    {
        Schema::dropIfExists('demande_anomalie_lignes');
        Schema::dropIfExists('demande_anomalies');
        Schema::dropIfExists('demande_evenements');
        Schema::dropIfExists('demande_lignes');
        Schema::dropIfExists('demandes');
    }

    /**
     * Règles de cohérence : nom => [table, condition (colonnes préfixées par « :p »), colonnes].
     *
     * Une condition ne doit jamais valoir NULL : en SQL, un CHECK « inconnu » est accepté
     * (et un trigger WHEN NULL ne se déclenche pas). D'où le COALESCE sur le type.
     */
    private function regles(): array
    {
        return [
            'demandes_destination_coherente' => ['demandes', <<<'SQL'
                (:pdestination_type IS NULL AND :pdestination_departement_id IS NULL AND :pdestination_service_id IS NULL AND :pdestination_utilisateur_id IS NULL)
                OR (COALESCE(:pdestination_type, '') = 'DEPARTEMENT' AND :pdestination_service_id IS NULL AND :pdestination_utilisateur_id IS NULL)
                OR (COALESCE(:pdestination_type, '') = 'SERVICE' AND :pdestination_departement_id IS NULL AND :pdestination_utilisateur_id IS NULL)
                OR (COALESCE(:pdestination_type, '') = 'UTILISATEUR' AND :pdestination_departement_id IS NULL AND :pdestination_service_id IS NULL)
                SQL,
                ['destination_type', 'destination_departement_id', 'destination_service_id', 'destination_utilisateur_id']],
            'demande_lignes_quantites_valides' => ['demande_lignes',
                ':pquantite_demandee >= 1 AND (:pquantite_fournie IS NULL OR :pquantite_fournie >= 0)',
                ['quantite_demandee', 'quantite_fournie']],
        ];
    }

    /**
     * MySQL, MariaDB et PostgreSQL : contraintes CHECK. SQLite (Blueprint ne sait pas
     * déclarer de CHECK) : triggers équivalents. Une violation lève une QueryException
     * qui contient le nom de la règle. Les triggers disparaissent avec leur table.
     */
    private function creerRegles(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';

        foreach ($this->regles() as $nom => [$table, $condition, $colonnes]) {
            if (! $sqlite) {
                DB::statement("ALTER TABLE $table ADD CONSTRAINT $nom CHECK (".str_replace(':p', '', $condition).')');

                continue;
            }

            $nouvelle = str_replace(':p', 'NEW.', $condition);
            DB::statement("CREATE TRIGGER {$nom}_insert BEFORE INSERT ON $table WHEN NOT ($nouvelle) BEGIN SELECT RAISE(ABORT, 'CHECK constraint failed: $nom'); END");
            DB::statement("CREATE TRIGGER {$nom}_update BEFORE UPDATE OF ".implode(', ', $colonnes)." ON $table WHEN NOT ($nouvelle) BEGIN SELECT RAISE(ABORT, 'CHECK constraint failed: $nom'); END");
        }
    }
};
