<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Référentiels : applications (SFD §4), catégories de ressources et ressources (SFD §5).
 * Pas de suppression : désactivation (is_active).
 */
return new class extends Migration
{
    public function up(): void
    {
        // SFD §4.3. Ajoutées par tout utilisateur ; created_by = créateur, qui peut la modifier.
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->string('nom');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
        });

        // Gérées par l'administrateur (Matériel, Logiciel, Accès…).
        Schema::create('categories_ressources', function (Blueprint $table) {
            $table->id();
            $table->string('libelle', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
        });

        // SFD §5.3. Catégorie obligatoire.
        Schema::create('ressources', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->string('designation');
            $table->foreignId('categorie_id')->index()->constrained('categories_ressources')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->text('informations_complementaires')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ressources');
        Schema::dropIfExists('categories_ressources');
        Schema::dropIfExists('applications');
    }
};
