<?php

namespace Database\Factories;

use App\Models\CategorieRessource;
use App\Models\Ressource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ressource>
 */
class RessourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => strtoupper(fake()->unique()->bothify('RES-###')),
            'designation' => 'Ressource '.fake()->unique()->word(),
            'categorie_id' => fn () => CategorieRessource::firstOrCreate(['libelle' => 'Matériel'])->id,
            'description' => null,
            'informations_complementaires' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** Ressource rattachée à la catégorie de ce libellé (créée au besoin). */
    public function dansCategorie(string $libelle): static
    {
        return $this->state(fn () => ['categorie_id' => CategorieRessource::firstOrCreate(['libelle' => $libelle])->id]);
    }
}
