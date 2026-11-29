<?php

namespace Database\Factories;

use App\Models\CategorieRessource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CategorieRessource>
 */
class CategorieRessourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'libelle' => 'Catégorie '.fake()->unique()->word(),
            'description' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
