<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Organisation (SFD §2.3) : structures › départements › services, et rattachement
 * des utilisateurs à un service.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('structures', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('libelle');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('departements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('structure_id')->index()->constrained('structures')->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('libelle');
            $table->text('description')->nullable();
            // N+2 (RG-16) : rattaché directement au département, sans service ;
            // ne dirige qu'un seul département. Plusieurs départements sans responsable permis.
            $table->foreignId('responsable_id')->nullable()->unique()->constrained('utilisateurs')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('departement_id')->index()->constrained('departements')->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('libelle');
            $table->text('description')->nullable();
            // N+1 (RG-15) : doit être affecté au service.
            $table->foreignId('chef_id')->nullable()->index()->constrained('utilisateurs')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('utilisateurs', function (Blueprint $table) {
            // RG-03 : un seul service principal ; null = affectation en attente (RG-11),
            // ou responsable de département (N+2).
            $table->foreignId('service_id')->nullable()->index()->after('categorie')
                ->constrained('services')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('utilisateurs', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
            $table->dropIndex(['service_id']); // SQLite refuse de supprimer une colonne indexée
            $table->dropColumn('service_id');
        });
        Schema::dropIfExists('services');
        Schema::dropIfExists('departements');
        Schema::dropIfExists('structures');
    }
};
