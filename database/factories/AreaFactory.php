<?php

namespace Database\Factories;

use App\Models\Area;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Blok '.fake()->unique()->randomLetter().' '.fake()->numberBetween(1, 20),
            'rt' => str_pad((string) fake()->numberBetween(1, 12), 2, '0', STR_PAD_LEFT),
            'rw' => str_pad((string) fake()->numberBetween(1, 6), 2, '0', STR_PAD_LEFT),
            'odp' => 'ODP-'.fake()->numberBetween(1, 50),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
