<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ressource concernée par une anomalie de réception (SFD §9.2), avec la quantité en cause.
 */
class DemandeAnomalieLigne extends Model
{
    protected $table = 'demande_anomalie_lignes';

    protected $fillable = ['demande_ligne_id', 'quantite'];

    protected function casts(): array
    {
        return ['quantite' => 'integer'];
    }

    public function anomalie(): BelongsTo
    {
        return $this->belongsTo(DemandeAnomalie::class, 'demande_anomalie_id');
    }

    /** Ligne de la demande (ressource et quantités demandée / fournie). */
    public function demandeLigne(): BelongsTo
    {
        return $this->belongsTo(DemandeLigne::class);
    }
}
