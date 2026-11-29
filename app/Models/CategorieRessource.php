<?php

namespace App\Models;

use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catégorie de ressources (Matériel, Logiciel, Accès…), gérée par l'administrateur.
 * Pas de suppression : désactivation (elle n'est alors plus proposée pour les ressources).
 */
class CategorieRessource extends Model
{
    use HasAuditFields, HasFactory;

    protected $table = 'categories_ressources';

    protected $fillable = ['libelle', 'description', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function ressources(): HasMany
    {
        return $this->hasMany(Ressource::class, 'categorie_id');
    }
}
