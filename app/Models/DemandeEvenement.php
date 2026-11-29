<?php

namespace App\Models;

use App\Enums\ActionDemande;
use App\Enums\DemandeStatut;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Événement de l'historique d'une demande (SFD §13.2, RG-33).
 * Écrit uniquement par DemandeService ; jamais modifié ni supprimé individuellement.
 * Seule la suppression d'un brouillon (cascade en base) efface ses événements.
 */
class DemandeEvenement extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException("L'historique d'une demande ne peut pas être modifié (RG-33)."));
        static::deleting(fn () => throw new \LogicException("L'historique d'une demande ne peut pas être supprimé (RG-33)."));
    }

    protected $table = 'demande_evenements';

    protected $fillable = ['utilisateur_id', 'action', 'ancien_statut', 'nouveau_statut', 'niveau', 'commentaire'];

    protected function casts(): array
    {
        return [
            'action' => ActionDemande::class,
            'ancien_statut' => DemandeStatut::class,
            'nouveau_statut' => DemandeStatut::class,
            'created_at' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }
}
