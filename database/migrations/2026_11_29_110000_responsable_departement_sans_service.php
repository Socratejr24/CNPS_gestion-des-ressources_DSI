<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nouvelle règle : le responsable d'un département (N+2) est rattaché directement à son
 * département, sans service.
 *
 *  1. demandes.departement_demandeur_id : département du demandeur figé à la soumission
 *     (le service peut être absent pour un N+2). Rempli pour les demandes existantes.
 *  2. Les responsables actuels perdent leur service (sauf s'ils sont aussi chef de ce
 *     service : cas à régulariser à la main par l'administrateur).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            $table->foreignId('departement_demandeur_id')->nullable()->after('service_demandeur_id')
                ->constrained('departements')->restrictOnDelete();
        });

        foreach (DB::table('demandes')->whereNotNull('service_demandeur_id')->get(['id', 'service_demandeur_id']) as $demande) {
            DB::table('demandes')->where('id', $demande->id)->update([
                'departement_demandeur_id' => DB::table('services')->where('id', $demande->service_demandeur_id)->value('departement_id'),
            ]);
        }

        $responsables = DB::table('departements')->whereNotNull('responsable_id')->pluck('responsable_id');
        $chefs = DB::table('services')->whereNotNull('chef_id')->pluck('chef_id');
        DB::table('utilisateurs')
            ->whereIn('id', $responsables)
            ->whereNotIn('id', $chefs)
            ->update(['service_id' => null]);
    }

    public function down(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('departement_demandeur_id');
        });
    }
};
