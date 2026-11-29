<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catégories de ressources gérées par l'administrateur (au lieu d'un texte libre).
 *
 * Les catégories déjà saisies sur les ressources sont reprises automatiquement,
 * puis l'ancienne colonne texte `ressources.categorie` est supprimée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories_ressources', function (Blueprint $table) {
            $table->id();
            $table->string('libelle', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('ressources', function (Blueprint $table) {
            $table->foreignId('categorie_id')->nullable()->after('designation')
                ->constrained('categories_ressources')->restrictOnDelete();
        });

        // Reprise des catégories existantes (texte libre → table).
        $maintenant = now();
        foreach (DB::table('ressources')->whereNotNull('categorie')->distinct()->orderBy('categorie')->pluck('categorie') as $libelle) {
            $id = DB::table('categories_ressources')->insertGetId([
                'libelle' => $libelle, 'is_active' => true, 'created_at' => $maintenant, 'updated_at' => $maintenant,
            ]);
            DB::table('ressources')->where('categorie', $libelle)->update(['categorie_id' => $id]);
        }

        Schema::table('ressources', function (Blueprint $table) {
            $table->dropIndex(['categorie']);
            $table->dropColumn('categorie');
        });
    }

    public function down(): void
    {
        Schema::table('ressources', function (Blueprint $table) {
            $table->string('categorie', 100)->nullable()->after('designation')->index();
        });

        foreach (DB::table('categories_ressources')->get() as $categorie) {
            DB::table('ressources')->where('categorie_id', $categorie->id)->update(['categorie' => $categorie->libelle]);
        }

        Schema::table('ressources', function (Blueprint $table) {
            $table->dropConstrainedForeignId('categorie_id');
        });
        Schema::dropIfExists('categories_ressources');
    }
};
